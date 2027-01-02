<?php

namespace App\Http\Controllers;

use App\Support\Access;
use App\Support\Audit;
use App\Support\ExportTemp;
use App\Support\IksRubric;
use App\Support\Pdf;
use App\Support\Reporting;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Satu mesin rekap untuk semua periode dan pengelompokan; tampilan, PDF, dan Excel memakai data yang sama. */
class RecapController extends Controller
{
    public const PERIODS = ['harian' => 'Harian', 'mingguan' => 'Mingguan', 'bulanan' => 'Bulanan', 'triwulanan' => 'Triwulanan', 'semester' => 'Semester', 'tahunan' => 'Tahunan'];

    public const KINDS = ['desa' => 'Per desa/kelurahan', 'kecamatan' => 'Per kecamatan', 'jenis' => 'Per jenis kegiatan', 'anggota' => 'Per anggota', 'kapasitas' => 'Peningkatan kapasitas', 'sarpras' => 'Sarana prasarana', 'rentan' => 'Kelompok rentan', 'iks' => 'Indeks Keaktifan (pilot)', 'ipm' => 'Kesiapan bukti IPM'];

    public function index(Request $r)
    {
        return view('reports.recap', $this->build($r) + ['districts' => Access::villages()->get()->unique('district_id')->sortBy('district_name')->values(), 'villages' => Access::options()]);
    }

    public function export(Request $r, string $format)
    {
        $d = $this->build($r);
        abort_if(count($d['rows']) > Reporting::LIMIT, 422, 'Data terlalu banyak untuk satu ekspor.');
        Audit::log('export_'.$format, 'recap');
        $name = 'rekap-'.$d['kind'].'-'.$d['from'].'-sd-'.$d['to'];
        if ($format === 'pdf') {
            abort_if(count($d['rows']) > 1000, 422, 'Lebih dari 1.000 baris. Persempit wilayah atau gunakan Excel.');

            return Pdf::response('pdf.recap', $d, $name, 'A4', count($d['head']) > 6 ? 'landscape' : 'portrait');
        }
        $path = ExportTemp::create(storage_path('app/silisda-exports'));
        try {
            Reporting::writeSheet($d['head'], $d['rows'], $path, 'Rekap', $d['title'].' · '.$d['scope'].' · '.$d['from'].' s.d. '.$d['to'], true);
        } catch (\Throwable $e) {
            @unlink($path);
            throw $e;
        }

        return response()->download($path, $name.'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend();
    }

    public static function range(string $period, CarbonImmutable $d): array
    {
        return match ($period) {
            'harian' => [$d, $d],
            'mingguan' => [$d->startOfWeek(CarbonImmutable::MONDAY), $d->endOfWeek(CarbonImmutable::SUNDAY)],
            'bulanan' => [$d->startOfMonth(), $d->endOfMonth()],
            'triwulanan' => [$d->startOfQuarter(), $d->endOfQuarter()],
            'semester' => $d->month <= 6 ? [$d->startOfYear(), $d->setDate($d->year, 6, 30)] : [$d->setDate($d->year, 7, 1), $d->endOfYear()],
            'tahunan' => [$d->startOfYear(), $d->endOfYear()],
        };
    }

    private function build(Request $r): array
    {
        $v = $r->validate(['period' => ['nullable', Rule::in(array_keys(self::PERIODS))], 'date' => 'nullable|date_format:Y-m-d', 'from' => 'nullable|date_format:Y-m-d', 'kind' => ['nullable', Rule::in(array_keys(self::KINDS))], 'district' => 'nullable|integer', 'village' => 'nullable|integer']);
        $period = $v['period'] ?? 'bulanan';
        $kind = $v['kind'] ?? 'desa';
        if (isset($v['from']) && ! in_array($period, ['harian', 'mingguan'], true)) {
            $v['date'] = $v['from']; // dari pilihan bulan dan tahun
        }
        [$from, $to] = array_map(fn ($d) => $d->toDateString(), self::range($period, CarbonImmutable::parse($v['date'] ?? now()->toDateString())));
        Gate::authorize($kind === 'anggota' ? 'view-members' : ($kind === 'ipm' ? 'view-ipm' : 'use-silisda'));
        $areas = Access::villages()->when($v['district'] ?? null, fn ($q, $d) => $q->where('villages.district_id', $d))->when($v['village'] ?? null, fn ($q, $d) => $q->where('villages.id', $d))->get();
        $ids = $areas->pluck('id');
        $base = fn () => DB::table('silisda_records')->whereIn('silisda_records.village_id', $ids)->whereNull('silisda_records.archived_at');
        $inPeriod = fn () => $base()->whereBetween('record_date', [$from, $to]);

        [$head, $rows] = match ($kind) {
            'desa', 'kecamatan' => $this->areas($kind, $ids, $inPeriod),
            'jenis' => [['Jenis', 'Modul', 'Terverifikasi', 'Menunggu', 'Perlu perbaikan', 'Ditolak', 'Personel (terverifikasi)'], $inPeriod()->whereIn('module', ['kegiatan', 'posyandu', 'kapasitas_kader', 'aduan', 'kedaruratan', 'lapangan', 'pemilu'])
                ->groupBy('module', 'details->jenis')->orderBy('module')->get(['details->jenis as jenis', 'module', ...self::statuses(), DB::raw("sum(case when verify_status='terverifikasi' then coalesce(personnel,0) else 0 end) as p")])
                ->map(fn ($a) => [self::label($a->jenis ?? 'belum diisi'), config('silisda.modules')[$a->module]['name'], (int) $a->ok, (int) $a->wait, (int) $a->fix, (int) $a->no, (int) $a->p])->all()],
            'anggota' => [['Nomor registrasi', 'Nama', 'Desa/kelurahan', 'Laporan terverifikasi', 'Kegiatan diikuti', 'Pelatihan diikuti', 'Tugas hadir'], $this->people($ids, $from, $to)],
            'kapasitas' => [['Nomor', 'Judul', 'Jenis', 'Tanggal', 'Desa/kelurahan', 'Peserta tercatat', 'Hadir', 'Status'], $inPeriod()->where('module', 'kapasitas')->join('villages', 'villages.id', '=', 'silisda_records.village_id')->leftJoin('silisda_participants', 'record_id', '=', 'silisda_records.id')
                ->groupBy('silisda_records.id', 'report_no', 'title', 'details->jenis', 'record_date', 'villages.name', 'verify_status')->orderBy('record_date')->get(['report_no', 'title', 'details->jenis as jenis', 'record_date', 'villages.name as village', 'verify_status', DB::raw('count(silisda_participants.id) as n'), DB::raw("sum(case when presence='hadir' then 1 else 0 end) as h")])
                ->map(fn ($a) => [$a->report_no, $a->title, self::label($a->jenis), substr((string) $a->record_date, 0, 10), $a->village, (int) $a->n, (int) $a->h, config('laporan.verify')[$a->verify_status]])->all()],
            'sarpras' => [['Nomor', 'Barang', 'Kategori', 'Desa/kelurahan', 'Jumlah', 'Kondisi', 'Dibagikan', 'Dipelihara', 'Kebutuhan'], $this->assets($base)],
            'rentan' => [['Desa/kelurahan', 'Kecamatan', 'Lanjut usia', 'Penyandang disabilitas', 'Ibu hamil', 'Balita', 'Lainnya', 'Tanggal data'], $this->vulnerable($base, $areas, $to)],
            'iks' => [['Desa/kelurahan', 'Kecamatan', 'Periode', 'Rubrik', 'Skor pilot'], DB::table('silisda_iks_reviews')->join('villages', 'villages.id', '=', 'village_id')->join('districts', 'districts.id', '=', 'district_id')->whereIn('village_id', $ids)->where('status', 'accepted')->whereBetween('period', [$from, $to])->orderBy('villages.name')->get(['villages.name', 'districts.name as district', 'period', 'rubric', 'measures'])
                ->map(fn ($a) => [$a->name, $a->district, substr($a->period, 0, 7), $a->rubric, IksRubric::score(json_decode($a->measures, true) ?? [], IksRubric::weightsFor($a->rubric))])->all()],
            'ipm' => [['Kode', 'Indikator', 'Jawaban', 'Bukti aktif'], $this->ipm((int) substr($from, 0, 4))],
        };

        return ['period' => $period, 'date' => $v['date'] ?? now()->toDateString(), 'kind' => $kind, 'from' => $from, 'to' => $to, 'head' => $head, 'rows' => $rows, 'title' => 'Laporan '.strtolower(self::PERIODS[$period]).' · '.self::KINDS[$kind],
            'scope' => isset($v['village']) ? ($areas->first()?->name ?? '—') : (isset($v['district']) ? 'Kecamatan '.($areas->first()?->district_name ?? '—') : $ids->count().' desa/kelurahan dalam cakupan akun'), 'filter' => ['district' => $v['district'] ?? null, 'village' => $v['village'] ?? null]];
    }

    private function areas(string $kind, $ids, callable $q): array
    {
        $col = $kind === 'desa' ? 'villages' : 'districts';
        $rows = [];
        foreach (DB::table('villages')->join('districts', 'districts.id', '=', 'villages.district_id')->whereIn('villages.id', $ids)->select("$col.id", "$col.name", 'districts.name as district')->distinct()->orderBy('districts.name')->orderBy("$col.name")->get() as $a) {
            $rows[$a->id] = $kind === 'desa' ? [$a->district, $a->name, 0, 0, 0, 0, 0, 0, 0] : [$a->name, 0, 0, 0, 0, 0, 0, 0];
        }
        $o = $kind === 'desa' ? 2 : 1;
        foreach (DB::table('members')->join('villages', 'villages.id', '=', 'members.village_id')->whereIn('villages.id', $ids)->where('members.active', true)->groupBy($kind === 'desa' ? 'villages.id' : 'villages.district_id')->get([$kind === 'desa' ? 'villages.id as rid' : 'villages.district_id as rid', DB::raw('count(*) as n')]) as $a) {
            $rows[$a->rid][$o] = (int) $a->n;
        }
        $index = ['kegiatan' => 1, 'kapasitas' => 2, 'posyandu' => 3, 'aduan' => 4, 'kedaruratan' => 5];
        $group = $kind === 'desa' ? 'villages.id' : 'villages.district_id';
        foreach ($q()->join('villages', 'villages.id', '=', 'silisda_records.village_id')->groupBy($group, 'module', 'verify_status')->get([$group.' as rid', 'module', 'verify_status', DB::raw('count(*) as n')]) as $a) {
            if ($a->verify_status === 'terverifikasi' && isset($index[$a->module])) {
                $rows[$a->rid][$o + $index[$a->module]] += (int) $a->n;
            } elseif ($a->verify_status === 'menunggu') {
                $rows[$a->rid][$o + 6] += (int) $a->n;
            }
        }

        return [[...($kind === 'desa' ? ['Kecamatan', 'Desa/kelurahan'] : ['Kecamatan']), 'Anggota aktif', 'Kegiatan', 'Pelatihan', 'Posyandu', 'Aduan', 'Darurat', 'Menunggu verifikasi'], array_values($rows)];
    }

    private function people($ids, string $from, string $to): array
    {
        $count = fn ($q) => $q->groupBy('member_id')->pluck('n', 'member_id');
        $verified = fn () => DB::table('silisda_records')->whereIn('silisda_records.village_id', $ids)->whereNull('archived_at')->where('verify_status', 'terverifikasi')->whereBetween('record_date', [$from, $to]);
        $reports = $count($verified()->whereNotNull('member_id')->select('member_id', DB::raw('count(*) as n')));
        $joined = fn (string $m) => DB::table('silisda_participants')->join('silisda_records', 'silisda_records.id', '=', 'record_id')->where('module', $m)->where('verify_status', 'terverifikasi')->where('presence', 'hadir')->whereBetween('record_date', [$from, $to])->groupBy('silisda_participants.member_id')->select('silisda_participants.member_id', DB::raw('count(*) as n'))->pluck('n', 'member_id');
        [$act, $train] = [$joined('kegiatan'), $joined('kapasitas')];
        $duty = $count(DB::table('silisda_attendance')->join('silisda_assignments', 'silisda_assignments.id', '=', 'assignment_id')->whereIn('village_id', $ids)->where('presence', 'present')->whereBetween('duty_date', [$from, $to])->select('member_id', DB::raw('count(*) as n')));

        return DB::table('members')->join('villages', 'villages.id', '=', 'members.village_id')->whereIn('villages.id', $ids)->where('members.active', true)->orderBy('villages.name')->orderBy('members.name')->limit(Reporting::LIMIT + 1)->get(['members.id', 'reg_no', 'members.name', 'villages.name as village'])
            ->map(fn ($m) => [$m->reg_no ?? '—', $m->name, $m->village, (int) ($reports[$m->id] ?? 0), (int) ($act[$m->id] ?? 0), (int) ($train[$m->id] ?? 0), (int) ($duty[$m->id] ?? 0)])->all();
    }

    /** Data terverifikasi terakhir tiap desa sampai akhir periode; desa tanpa data tetap tampil. */
    private function vulnerable(callable $base, $areas, string $to): array
    {
        $last = $base()->where('module', 'rentan')->where('verify_status', 'terverifikasi')->where('record_date', '<=', $to)->orderBy('record_date')->orderBy('id')->get(['village_id', 'record_date', 'details'])->keyBy('village_id');

        return $areas->sortBy('name')->map(function ($a) use ($last) {
            $x = $last[$a->id] ?? null;
            $d = $x ? json_decode($x->details, true) : [];

            return [$a->name, $a->district_name, ...array_map(fn ($k) => $x ? (int) ($d[$k] ?? 0) : '—', ['lansia', 'disabilitas', 'ibu_hamil', 'balita', 'lainnya']), $x ? substr((string) $x->record_date, 0, 10) : 'Belum ada'];
        })->values()->all();
    }

    private function assets(callable $base): array
    {
        $moves = DB::table('silisda_asset_moves')->groupBy('record_id', 'kind')->get(['record_id', 'kind', DB::raw('sum(quantity) as n')])->groupBy('record_id');

        return $base()->where('module', 'sarpras')->join('villages', 'villages.id', '=', 'silisda_records.village_id')->orderBy('villages.name')->limit(Reporting::LIMIT + 1)->get(['silisda_records.id', 'report_no', 'title', 'details', 'villages.name as village'])
            ->map(function ($a) use ($moves) {
                $d = json_decode($a->details, true);
                $m = ($moves[$a->id] ?? collect())->pluck('n', 'kind');

                return [$a->report_no, $a->title, self::label($d['kategori'] ?? $d['jenis'] ?? '—'), $a->village, (int) ($d['jumlah'] ?? 0), self::label($d['kondisi'] ?? '—'), (int) ($m['distribusi'] ?? 0) + (int) ($m['mutasi'] ?? 0), (int) ($m['pemeliharaan'] ?? 0), (int) ($m['kebutuhan'] ?? 0)];
            })->all();
    }

    private function ipm(int $year): array
    {
        $report = DB::table('silisda_ipm_reports')->where('year', $year)->first();
        if (! $report) {
            return [];
        }
        $answers = DB::table('silisda_ipm_answers')->where('report_id', $report->id)->pluck('answer', 'indicator');
        $evidence = DB::table('silisda_ipm_evidence')->where('report_id', $report->id)->whereNull('superseded_at')->groupBy('indicator')->select('indicator', DB::raw('count(*) as n'))->pluck('n', 'indicator');
        $rows = [];
        foreach (\App\Support\Ipm::indicators(json_decode($report->instrument_snapshot, true)) as $code => $i) {
            $rows[] = [$code, $i['label'], self::label($answers[$code] ?? 'belum diisi'), (int) ($evidence[$code] ?? 0)];
        }

        return $rows;
    }

    private static function statuses(): array
    {
        return array_map(fn ($a, $s) => DB::raw("sum(case when verify_status='$s' then 1 else 0 end) as $a"), ['ok', 'wait', 'fix', 'no'], ['terverifikasi', 'menunggu', 'perbaikan', 'ditolak']);
    }

    private static function label(?string $s): string
    {
        return ucfirst(str_replace('_', ' ', (string) $s));
    }
}

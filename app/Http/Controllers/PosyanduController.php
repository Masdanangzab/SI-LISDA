<?php

namespace App\Http\Controllers;

use App\Support\Access;
use App\Support\Audit;
use App\Support\CadreImport;
use App\Support\Cadres;
use App\Support\ExportTemp;
use App\Support\Pdf;
use App\Support\Reporting;
use App\Support\Tgl;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Posyandu 6 SPM Bidang Trantibumlinmas: data kader per desa dan rekap bulanan. */
class PosyanduController extends Controller
{
    /** Di atas jumlah ini rincian hanya ada pada berkas Excel agar PDF tetap ringan. */
    private const PDF_ROWS = 600;

    public function cadres(Request $r)
    {
        $v = $r->validate(['q' => 'nullable|string|max:100', 'village' => 'nullable|integer', 'state' => 'nullable|in:aktif,nonaktif']);
        $count = fn (string $module) => DB::raw("(select count(*) from silisda_record_cadres x join silisda_records r on r.id=x.record_id where x.cadre_id=silisda_cadres.id and r.module='$module' and r.verify_status='terverifikasi' and r.archived_at is null) as n_$module");
        $items = Access::scoped('silisda_cadres')->join('villages', 'villages.id', '=', 'silisda_cadres.village_id')->leftJoin('silisda_posyandu', 'silisda_posyandu.id', '=', 'silisda_cadres.posyandu_id')
            ->when($v['q'] ?? null, fn ($q, $t) => $q->where('silisda_cadres.name', 'like', '%'.addcslashes($t, '%_\\').'%'))
            ->when($v['village'] ?? null, fn ($q, $t) => $q->where('silisda_cadres.village_id', $t))
            ->when($v['state'] ?? null, fn ($q, $t) => $q->where('silisda_cadres.active', $t === 'aktif'))
            ->orderBy('villages.name')->orderBy('silisda_cadres.name')
            ->paginate(30, ['silisda_cadres.*', 'villages.name as village_name', 'silisda_posyandu.name as posyandu_name', $count('posyandu'), $count('kapasitas_kader')])->withQueryString();
        $edit = Gate::allows('edit-cadres');
        foreach ($items as $c) {
            $c->phone = $edit && $c->phone ? Crypt::decryptString($c->phone) : null;
        }
        $with = Access::scoped('silisda_cadres')->where('active', true)->distinct()->count('village_id');

        return view('posyandu.cadres', ['items' => $items, 'villages' => Access::options(), 'with' => $with, 'posyandu' => $edit ? Access::scoped('silisda_posyandu')->where('active', true)->orderBy('name')->get(['id', 'name', 'village_id']) : collect()]);
    }

    public function cadreSave(Request $r, ?int $id = null)
    {
        $r->merge(['name' => preg_replace('/\s+/u', ' ', trim((string) $r->input('name')))]);
        $old = $id ? (Access::scoped('silisda_cadres')->where('silisda_cadres.id', $id)->first() ?? abort(404)) : null;
        $v = $r->validate(['village_id' => 'required|integer', 'posyandu_id' => 'nullable|integer', 'name' => ['required', 'string', 'max:150', Rule::unique('silisda_cadres')->where('village_id', $r->input('village_id'))->ignore($id)], 'gender' => 'required|in:L,P',
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+ \-]+$/'], 'sk_number' => 'nullable|string|max:150', 'since' => 'nullable|date_format:Y-m-d|before_or_equal:today', 'active' => 'required|boolean'],
            ['name.unique' => 'Nama ini sudah terdaftar sebagai kader di desa tersebut. Bila orangnya berbeda, tambahkan pembeda pada nama.']);
        $village = Access::village((int) $v['village_id'])->id;
        // Riwayat laporan kader melekat pada desanya.
        abort_if($old && (int) $old->village_id !== (int) $village && DB::table('silisda_record_cadres')->where('cadre_id', $id)->exists(), 409, 'Kader yang sudah tercatat pada laporan tidak dapat dipindah desa. Nonaktifkan, lalu daftarkan di desa baru.');
        if ($v['posyandu_id'] ?? null) {
            abort_unless(DB::table('silisda_posyandu')->where('id', $v['posyandu_id'])->where('village_id', $village)->exists(), 404);
        }
        $v['phone'] = ($v['phone'] ?? null) ? Crypt::encryptString($v['phone']) : null;
        if ($id) {
            DB::table('silisda_cadres')->where('id', $id)->update($v + ['updated_at' => now()]);
        } else {
            $id = DB::table('silisda_cadres')->insertGetId($v + ['created_at' => now(), 'updated_at' => now()]);
        }
        Audit::log($old ? 'updated' : 'created', 'cadre', $id);

        return redirect()->route('cadres', ['village' => $village])->with('ok', 'Data kader tersimpan.');
    }

    public function importForm()
    {
        return view('posyandu.import', ['result' => session('import')]);
    }

    public function importTemplate()
    {
        return CadreImport::template();
    }

    public function import(Request $r)
    {
        $r->validate(['file' => 'required|file|mimes:xlsx|max:5120']);
        $result = CadreImport::run($r->file('file')->getRealPath(), $r->boolean('apply'));
        Audit::log($r->boolean('apply') ? 'imported' : 'import_checked', 'cadre');

        return redirect()->route('cadres.import')->with('import', $result);
    }

    public function recap(Request $r)
    {
        return view('posyandu.recap', $this->build($r) + ['districts' => Access::villages()->get()->unique('district_id')->sortBy('district_name')->values(), 'villages' => Access::options()]);
    }

    public function export(Request $r, string $format)
    {
        $d = $this->build($r);
        Audit::log('export_'.$format, 'posyandu_recap');
        $name = 'rekap-posyandu-trantibumlinmas-'.$d['month'];
        if ($format === 'pdf') {
            $d['skipped'] = array_sum(array_map(fn ($t) => count($t['rows']), $d['tables'])) > self::PDF_ROWS;

            return Pdf::response('pdf.posyandu-recap', $d, $name, 'A4', 'landscape');
        }
        abort_if(max(array_map(fn ($t) => count($t['rows']), $d['tables'])) > Reporting::LIMIT, 422, 'Data terlalu banyak untuk satu ekspor. Persempit wilayah.');
        $caption = ' · Posyandu 6 SPM Bidang Trantibumlinmas · '.$d['scope'].' · '.$d['label'];
        $sheets = [['name' => 'Rekap desa', 'caption' => 'Rekap per desa/kelurahan'.$caption, 'head' => $d['head'], 'rows' => [...$d['summary'], $d['total']]]];
        foreach ($d['tables'] as $t) {
            $sheets[] = ['name' => $t['sheet'], 'caption' => $t['title'].$caption, 'head' => $t['head'], 'rows' => array_column($t['rows'], 'cells')];
        }
        $path = ExportTemp::create(storage_path('app/silisda-exports'));
        try {
            Reporting::writeBook($sheets, $path, true);
        } catch (\Throwable $e) {
            @unlink($path);
            throw $e;
        }

        return response()->download($path, $name.'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend();
    }

    private function build(Request $r): array
    {
        $v = $r->validate(['month' => 'nullable|date_format:Y-m', 'district' => 'nullable|integer', 'village' => 'nullable|integer']);
        $month = CarbonImmutable::createFromFormat('!Y-m', $v['month'] ?? now()->format('Y-m'));
        $areas = Access::villages()->when($v['district'] ?? null, fn ($q, $d) => $q->where('villages.district_id', $d))->when($v['village'] ?? null, fn ($q, $d) => $q->where('villages.id', $d))
            ->orderBy('districts.name')->orderBy('villages.name')->get()->keyBy('id');
        $ids = $areas->keys();
        $cadres = DB::table('silisda_cadres')->leftJoin('silisda_posyandu', 'silisda_posyandu.id', '=', 'posyandu_id')->whereIn('silisda_cadres.village_id', $ids)->orderBy('silisda_cadres.name')
            ->get(['silisda_cadres.id', 'silisda_cadres.name', 'silisda_cadres.village_id', 'silisda_cadres.active', 'silisda_posyandu.name as posyandu'])->keyBy('id');
        $base = fn () => DB::table('silisda_records')->whereNull('silisda_records.archived_at')->whereBetween('record_date', [$month->toDateString(), $month->endOfMonth()->toDateString()])
            ->whereIn('module', Cadres::MODULES)->where('verify_status', '<>', 'ditolak')
            // Pelatihan di desa lain tetap masuk rekap desa asal kader yang mengikutinya.
            ->where(fn ($q) => $q->whereIn('silisda_records.village_id', $ids)->orWhere(fn ($q) => $q->where('module', 'kapasitas_kader')->whereExists(fn ($q) => $q->from('silisda_record_cadres')->join('silisda_cadres', 'silisda_cadres.id', '=', 'cadre_id')->whereColumn('record_id', 'silisda_records.id')->whereIn('silisda_cadres.village_id', $ids))));
        $links = [];
        foreach (DB::table('silisda_record_cadres')->whereIn('record_id', $base()->select('silisda_records.id'))->get(['record_id', 'cadre_id']) as $l) {
            if (isset($cadres[$l->cadre_id])) {
                $links[$l->record_id][] = $cadres[$l->cadre_id];
            }
        }
        $records = $base()->join('villages', 'villages.id', '=', 'silisda_records.village_id')->leftJoin('silisda_posyandu', 'silisda_posyandu.id', '=', 'posyandu_id')->orderBy('record_date')->orderBy('silisda_records.id')
            ->get(['silisda_records.id', 'report_no', 'module', 'title', 'record_date', 'details', 'verify_status', 'silisda_records.village_id', 'villages.name as village', 'silisda_posyandu.name as posyandu']);

        $zero = ['ok' => 0, 'wait' => 0, 'served' => 0, 'duty' => [], 'train' => 0, 'trained' => []];
        $sum = array_fill_keys($ids->all(), $zero);
        $all = $zero;
        $per = [];
        $acts = $trains = [];
        foreach ($records as $x) {
            $d = json_decode($x->details, true) ?? [];
            if (! in_array($d['bidang'] ?? 'trantibumlinmas', [null, 'trantibumlinmas'], true)) {
                continue; // Catatan lama untuk bidang SPM lain bukan bagian menu ini.
            }
            $who = $links[$x->id] ?? [];
            $inside = isset($sum[$x->village_id]);
            $ok = $x->verify_status === 'terverifikasi';
            $status = config('laporan.verify')[$x->verify_status];
            $date = Tgl::d($x->record_date);
            $kind = isset($d['jenis']) ? ucfirst(str_replace('_', ' ', $d['jenis'])) : 'Belum diisi';
            if ($x->module === 'posyandu') {
                if ($ok) {
                    foreach ([&$sum[$x->village_id], &$all] as &$s) {
                        $s['ok']++;
                        $s['served'] += (int) ($d['jumlah'] ?? 0);
                        foreach ($who as $c) {
                            $s['duty'][$c->id] = true;
                        }
                    }
                    unset($s);
                } else {
                    $sum[$x->village_id]['wait']++;
                    $all['wait']++;
                }
                $acts[] = ['id' => $x->id, 'cells' => [$x->report_no, $date, $x->village, $x->posyandu ?? '—', $x->title, $kind, $this->people($who), (int) ($d['jumlah'] ?? 0), $status]];
            } else {
                $trains[] = ['id' => $inside ? $x->id : null, 'cells' => [$x->report_no, $date, $x->village, $x->title, $kind, $d['materi'] ?? '—', $d['penyelenggara'] ?? '—', $this->people($who), count($who), $status]];
                if ($ok) {
                    $touched = array_unique([...($inside ? [$x->village_id] : []), ...array_map(fn ($c) => $c->village_id, $who)]);
                    foreach ($touched as $id) {
                        $sum[$id]['train']++;
                    }
                    $all['train']++;
                    foreach ($who as $c) {
                        $sum[$c->village_id]['trained'][$c->id] = $all['trained'][$c->id] = true;
                    }
                }
            }
            if ($ok) {
                foreach ($who as $c) {
                    $per[$c->id][$x->module] = ($per[$c->id][$x->module] ?? 0) + 1;
                }
            }
        }
        $active = $cadres->where('active', true)->countBy('village_id');
        $cells = fn (array $s, int $n) => [$n, $s['ok'], $s['wait'], count($s['duty']), $s['served'], $s['train'], count($s['trained'])];
        $summary = [];
        $reported = 0;
        foreach ($areas as $id => $a) {
            $s = $sum[$id];
            $reported += $s['ok'] > 0 ? 1 : 0;
            $summary[] = [$a->district_name, $a->name, ...$cells($s, (int) ($active[$id] ?? 0)), $s['ok'] ? 'Sudah melapor' : ($s['wait'] ? 'Menunggu verifikasi' : 'Belum melapor')];
        }
        $people = $cadres->filter(fn ($c) => $c->active || isset($per[$c->id]))->sortBy(fn ($c) => $areas[$c->village_id]->name.' '.$c->name)
            ->map(fn ($c) => ['id' => null, 'cells' => [$c->name, $areas[$c->village_id]->name, $c->posyandu ?? '—', $per[$c->id]['posyandu'] ?? 0, $per[$c->id]['kapasitas_kader'] ?? 0]])->values()->all();

        return [
            'month' => $month->format('Y-m'), 'prev' => $month->subMonth()->format('Y-m'), 'next' => $month->addMonth()->format('Y-m'), 'label' => $month->locale('id')->translatedFormat('F Y'),
            'scope' => isset($v['village']) ? ($areas->first()?->name ?? '—') : (isset($v['district']) ? 'Kecamatan '.($areas->first()?->district_name ?? '—') : $ids->count().' desa/kelurahan dalam cakupan akun'),
            'head' => ['Kecamatan', 'Desa/kelurahan', 'Kader aktif', 'Laporan terverifikasi', 'Belum terverifikasi', 'Kader bertugas', 'Penerima layanan', 'Kegiatan kapasitas', 'Kader dilatih', 'Keterangan'],
            'summary' => $summary, 'total' => ['Jumlah', $ids->count().' desa/kelurahan', ...$cells($all, (int) $active->sum()), $reported.' sudah melapor'], 'reported' => $reported, 'all' => $all,
            'tables' => [
                ['title' => 'Laporan kegiatan kader', 'sheet' => 'Kegiatan kader', 'empty' => 'Belum ada laporan kegiatan pada bulan ini', 'head' => ['Nomor', 'Tanggal', 'Desa/kelurahan', 'Posyandu', 'Kegiatan', 'Jenis layanan', 'Kader', 'Penerima', 'Status'], 'rows' => $acts],
                ['title' => 'Pengembangan kapasitas kader', 'sheet' => 'Kapasitas kader', 'empty' => 'Belum ada pengembangan kapasitas pada bulan ini', 'head' => ['Nomor', 'Tanggal', 'Tempat', 'Kegiatan', 'Jenis', 'Materi', 'Penyelenggara', 'Kader', 'Jumlah kader', 'Status'], 'rows' => $trains],
                ['title' => 'Keikutsertaan kader', 'sheet' => 'Per kader', 'empty' => 'Belum ada kader terdaftar', 'head' => ['Nama kader', 'Desa/kelurahan', 'Posyandu', 'Kegiatan terverifikasi', 'Pengembangan kapasitas'], 'rows' => $people],
            ],
        ];
    }

    private function people(array $cadres): string
    {
        $names = array_map(fn ($c) => $c->name, $cadres);
        sort($names);

        return $names ? implode(', ', array_slice($names, 0, 5)).(count($names) > 5 ? ', dan '.(count($names) - 5).' lainnya' : '') : 'Belum dicantumkan';
    }
}

<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Agregat dashboard. Angka resmi hanya memakai laporan terverifikasi; yang menunggu ditampilkan terpisah. */
final class Stats
{
    /** @var list<int> */
    private array $ids;

    public function __construct(array $villageIds, public readonly string $from, public readonly string $to)
    {
        $this->ids = $villageIds;
    }

    public static function period(?string $from, ?string $to): array
    {
        $now = CarbonImmutable::now();

        return [$from ?? $now->startOfMonth()->subMonths(11)->toDateString(), $to ?? $now->toDateString()];
    }

    public function records(?string $module = null)
    {
        return DB::table('silisda_records')->whereIn('silisda_records.village_id', $this->ids)->whereNull('archived_at')->when($module, fn ($q) => $q->where('module', $module));
    }

    public function inPeriod(?string $module = null)
    {
        return $this->records($module)->whereBetween('record_date', [$this->from, $this->to]);
    }

    public function members(): array
    {
        $r = DB::table('members')->whereIn('village_id', $this->ids)->selectRaw('count(*) as total, sum(case when active then 1 else 0 end) as active')->first();

        return ['total' => (int) $r->total, 'active' => (int) $r->active, 'inactive' => (int) $r->total - (int) $r->active];
    }

    public function summary(): array
    {
        $kinds = ['patroli' => ['patroli', 'ronda_malam', 'siskamling'], 'pengamanan' => ['pengamanan_masyarakat', 'pengamanan_fasum']];
        $by = [];
        foreach ($this->inPeriod()->whereIn('module', ['kegiatan', 'kapasitas'])->where('verify_status', 'terverifikasi')
            ->select('module', 'details->jenis as jenis', DB::raw('count(*) as n'))->groupBy('module', 'details->jenis')->get() as $r) {
            $by[$r->module][$r->jenis] = (int) $r->n;
        }
        $posts = $this->json('poskamling', 'aktif');
        $assets = $this->json('sarpras', 'kondisi');

        return $this->members() + [
            'activities' => array_sum($by['kegiatan'] ?? []),
            'patrols' => array_sum(array_intersect_key($by['kegiatan'] ?? [], array_flip($kinds['patroli']))),
            'guards' => array_sum(array_intersect_key($by['kegiatan'] ?? [], array_flip($kinds['pengamanan']))),
            'kinds' => $by['kegiatan'] ?? [],
            'training' => array_sum($by['kapasitas'] ?? []),
            'posts' => array_sum($posts), 'posts_active' => $posts['aktif'] ?? 0, 'posts_inactive' => $posts['tidak_aktif'] ?? 0,
            'assets' => $assets,
            'pending' => $this->records()->where('verify_status', 'menunggu')->count(),
            'emergencies' => $this->inPeriod('kedaruratan')->count(),
            'open_cases' => $this->records()->whereIn('module', ['aduan', 'kedaruratan'])->where('handling_status', '<>', 'selesai')->where('verify_status', '<>', 'ditolak')->count(),
        ];
    }

    private function json(string $module, string $key): array
    {
        return $this->records($module)->select('details->'.$key.' as k', DB::raw('count(*) as n'))->groupBy('details->'.$key)->pluck('n', 'k')->map(fn ($n) => (int) $n)->all();
    }

    /** Kegiatan per bulan, maksimal 12 bulan terakhir dalam periode. */
    public function monthly(): array
    {
        $end = CarbonImmutable::parse($this->to)->startOfMonth();
        $start = CarbonImmutable::parse($this->from)->startOfMonth();
        $start = $start->lt($end->subMonths(11)) ? $end->subMonths(11) : $start;
        $out = [];
        for ($m = $start; $m->lte($end); $m = $m->addMonth()) {
            $out[$m->format('Y-m')] = ['label' => $m->locale('id')->translatedFormat('M y'), 'verified' => 0, 'pending' => 0];
        }
        $month = DB::getDriverName() === 'sqlite' ? "strftime('%Y-%m', record_date)" : "date_format(record_date, '%Y-%m')";
        foreach ($this->inPeriod('kegiatan')->whereIn('verify_status', ['terverifikasi', 'menunggu'])->selectRaw("$month as m, verify_status as s, count(*) as n")->groupByRaw("$month, verify_status")->get() as $r) {
            if (isset($out[$r->m])) {
                $out[$r->m][$r->s === 'terverifikasi' ? 'verified' : 'pending'] = (int) $r->n;
            }
        }

        return array_values($out);
    }

    /** Rekap per kecamatan; untuk akun desa menjadi satu baris. */
    public function regions(string $by = 'district'): array
    {
        $col = $by === 'district' ? 'districts' : 'villages';
        $rows = [];
        foreach (DB::table('villages')->join('districts', 'districts.id', '=', 'villages.district_id')->whereIn('villages.id', $this->ids)
            ->select("$col.id", "$col.name", 'districts.name as district')->distinct()->orderBy("$col.name")->get() as $r) {
            $rows[$r->id] = ['name' => $r->name, 'district' => $r->district, 'members' => 0, 'activities' => 0, 'training' => 0, 'posts' => 0, 'pending' => 0];
        }
        $join = fn ($q, string $t) => $q->join('villages', 'villages.id', '=', $t.'.village_id')->join('districts', 'districts.id', '=', 'villages.district_id')->groupBy("$col.id")->select("$col.id as rid", DB::raw('count(*) as n'));
        $fill = function ($q, string $key) use (&$rows) {
            foreach ($q->get() as $r) {
                $rows[$r->rid][$key] = (int) $r->n;
            }
        };
        $fill($join(DB::table('members')->whereIn('members.village_id', $this->ids)->where('members.active', true), 'members'), 'members');
        $fill($join($this->inPeriod('kegiatan')->where('verify_status', 'terverifikasi'), 'silisda_records'), 'activities');
        $fill($join($this->inPeriod('kapasitas')->where('verify_status', 'terverifikasi'), 'silisda_records'), 'training');
        $fill($join($this->records('poskamling'), 'silisda_records'), 'posts');
        $fill($join($this->records()->where('verify_status', 'menunggu'), 'silisda_records'), 'pending');

        return array_values($rows);
    }
}

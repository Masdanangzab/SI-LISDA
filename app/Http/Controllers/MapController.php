<?php

namespace App\Http\Controllers;

use App\Support\Access;
use App\Support\Boundary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class MapController extends Controller
{
    public const LAYERS = ['kegiatan' => 'Kegiatan', 'patroli' => 'Patroli dan ronda', 'pengamanan' => 'Pengamanan', 'kedaruratan' => 'Kejadian darurat', 'aduan' => 'Potensi gangguan', 'poskamling' => 'Poskamling', 'posyandu' => 'Posyandu', 'kapasitas_kader' => 'Kapasitas kader Posyandu', 'kapasitas' => 'Peningkatan kapasitas', 'sarpras' => 'Sarana prasarana', 'lapangan' => 'Laporan lapangan', 'pemilu' => 'Pemilu dan pemilihan', 'rentan' => 'Kelompok rentan'];

    public function index()
    {
        return view('gis.peta', ['layers' => self::LAYERS, 'districts' => Access::villages()->get()->unique('district_id')->sortBy('district_name')->values(), 'villages' => Access::options()]);
    }

    public function data(Request $r)
    {
        $v = $r->validate([
            'from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d|after_or_equal:from', 'district' => 'nullable|integer', 'village' => 'nullable|integer',
            'layers' => 'nullable|array', 'layers.*' => Rule::in(array_keys(self::LAYERS)), 'status' => ['nullable', Rule::in(array_keys(config('laporan.verify')))],
        ]);
        $layers = $v['layers'] ?? array_keys(self::LAYERS);
        $ids = Access::villages()->when($v['district'] ?? null, fn ($q, $d) => $q->where('villages.district_id', $d))->when($v['village'] ?? null, fn ($q, $d) => $q->where('villages.id', $d))->pluck('villages.id');
        $limit = 5000;
        $rows = DB::table('silisda_records')->join('villages', 'villages.id', '=', 'silisda_records.village_id')->whereIn('silisda_records.village_id', $ids)
            ->whereNull('archived_at')->whereNotNull('silisda_records.lat')->whereIn('module', array_keys(config('silisda.modules')))
            ->when($v['status'] ?? null, fn ($q, $s) => $q->where('verify_status', $s), fn ($q) => $q->where('verify_status', '<>', 'ditolak'))
            // Pos dan barang adalah data tetap, sehingga tidak ikut saringan tanggal.
            ->when(isset($v['from']) || isset($v['to']), fn ($q) => $q->where(fn ($q) => $q->whereIn('module', ['poskamling', 'sarpras'])->orWhere(fn ($q) => $q->when($v['from'] ?? null, fn ($q, $d) => $q->where('record_date', '>=', $d))->when($v['to'] ?? null, fn ($q, $d) => $q->where('record_date', '<=', $d)))))
            ->orderByDesc('silisda_records.id')->limit($limit + 1)
            ->get(['silisda_records.id', 'report_no', 'title', 'module', 'details', 'silisda_records.lat', 'silisda_records.lon', 'record_date', 'verify_status', 'loc_flag', 'priority', 'villages.name as village']);
        $points = [];
        foreach ($rows->take($limit) as $a) {
            $jenis = json_decode($a->details, true)['jenis'] ?? '';
            $layer = $a->module !== 'kegiatan' ? $a->module : (in_array($jenis, ['patroli', 'ronda_malam', 'siskamling'], true) ? 'patroli' : (str_starts_with($jenis, 'pengamanan') ? 'pengamanan' : 'kegiatan'));
            if (in_array($layer, $layers, true)) {
                $points[] = ['id' => $a->id, 'layer' => $layer, 'no' => $a->report_no, 'title' => $a->title, 'lat' => (float) $a->lat, 'lon' => (float) $a->lon, 'date' => substr((string) $a->record_date, 0, 10), 'status' => config('laporan.verify')[$a->verify_status], 'verified' => $a->verify_status === 'terverifikasi', 'outside' => $a->loc_flag === 'di_luar', 'village' => $a->village, 'url' => route('reports.show', $a->id)];
            }
        }
        if (in_array('posyandu', $layers, true)) {
            foreach (DB::table('silisda_posyandu')->join('villages', 'villages.id', '=', 'village_id')->whereIn('village_id', $ids)->where('silisda_posyandu.active', true)->whereNotNull('lat')->get(['silisda_posyandu.*', 'villages.name as village']) as $p) {
                $points[] = ['id' => 'p'.$p->id, 'layer' => 'posyandu', 'no' => 'Posyandu', 'title' => $p->name, 'lat' => (float) $p->lat, 'lon' => (float) $p->lon, 'date' => null, 'status' => 'Terdaftar', 'verified' => true, 'outside' => false, 'village' => $p->village, 'url' => null];
            }
        }

        return response()->json(['points' => $points, 'truncated' => $rows->count() > $limit]);
    }

    /** Batas resmi hasil impor admin beserta jumlah anggota aktif per desa (agregat, bukan lokasi rumah). */
    public function boundaries()
    {
        $villages = Access::options()->keyBy('code');
        $members = Gate::allows('use-silisda') ? Access::scoped('members')->where('members.active', true)->select('village_id', DB::raw('count(*) as n'))->groupBy('village_id')->pluck('n', 'village_id') : collect();
        $geo = is_file(Boundary::path()) ? json_decode((string) file_get_contents(Boundary::path()), true) : null;
        $features = [];
        foreach ($geo['features'] ?? [] as $f) {
            if ($v = $villages[$f['properties']['code'] ?? ''] ?? null) {
                $features[] = ['type' => 'Feature', 'geometry' => $f['geometry'], 'properties' => ['name' => $v->name, 'district' => $v->district_name, 'members' => (int) ($members[$v->id] ?? 0)]];
            }
        }

        return response()->json(['type' => 'FeatureCollection', 'features' => $features, 'source' => $geo['source'] ?? null, 'total' => $villages->count()]);
    }
}

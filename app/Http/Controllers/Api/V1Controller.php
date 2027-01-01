<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PortalController;
use App\Models\User;
use App\Services\ReportService;
use App\Support\Access;
use App\Support\Audit;
use App\Support\ReportEvidence;
use App\Support\Stats;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** API versi 1. Cakupan token dan wilayah akun sama-sama diperiksa pada setiap permintaan. */
class V1Controller extends Controller
{
    /** Token anggota untuk aplikasi seluler; akun petugas memakai token yang dibuat administrator. */
    public function login(Request $r)
    {
        $v = $r->validate(['email' => 'required|email|max:191', 'password' => 'required|string|max:256', 'device' => 'required|string|max:100']);
        $ok = Auth::guard('web')->validate(['email' => strtolower($v['email']), 'password' => $v['password'], 'active' => true, 'role' => 'anggota']);
        $user = $ok ? User::where('email', strtolower($v['email']))->first() : null;
        if (! $user || ! $user->can('member-portal') || $user->must_change_password) {
            return response()->json(['message' => $user?->must_change_password ? 'Ganti kata sandi awal melalui situs terlebih dahulu.' : 'Email atau kata sandi tidak sesuai.'], 401);
        }
        Audit::log('token_created', 'user', $user->id, $user->id);

        return response()->json(['token' => $user->createToken($v['device'], ['laporan:kirim'], now()->addDays(30))->plainTextToken, 'expires_in_days' => 30]);
    }

    public function regions()
    {
        return response()->json(['data' => Access::options()->map(fn ($v) => ['kode' => $v->code, 'nama' => $v->name, 'jenis' => $v->type, 'kecamatan' => $v->district_name, 'aktif' => (bool) $v->active])]);
    }

    public function statistics(Request $r)
    {
        $v = $r->validate(['dari' => 'nullable|date_format:Y-m-d', 'sampai' => 'nullable|date_format:Y-m-d|after_or_equal:dari']);
        [$from, $to] = Stats::period($v['dari'] ?? null, $v['sampai'] ?? null);
        $s = (new Stats(Access::villageIds()->pluck('villages.id')->all(), $from, $to))->summary();
        Audit::log('api_read', 'statistics');

        return response()->json(['periode' => ['dari' => $from, 'sampai' => $to], 'data' => ['anggota_aktif' => $s['active'], 'kegiatan_terverifikasi' => $s['activities'], 'patroli' => $s['patrols'], 'pengamanan' => $s['guards'], 'pelatihan' => $s['training'], 'poskamling_aktif' => $s['posts_active'], 'menunggu_verifikasi' => $s['pending']]]);
    }

    /** Hanya laporan terverifikasi, tanpa nama anggota maupun identitas pelapor. */
    public function reports(Request $r)
    {
        $v = $r->validate(['modul' => ['nullable', Rule::in(array_keys(config('silisda.modules')))], 'dari' => 'nullable|date_format:Y-m-d', 'sampai' => 'nullable|date_format:Y-m-d', 'per_halaman' => 'nullable|integer|between:1,100']);
        $p = Access::scoped('silisda_records')->join('villages', 'villages.id', '=', 'silisda_records.village_id')->whereNull('archived_at')->where('verify_status', 'terverifikasi')
            ->when($v['modul'] ?? null, fn ($q, $x) => $q->where('module', $x))->when($v['dari'] ?? null, fn ($q, $x) => $q->where('record_date', '>=', $x))->when($v['sampai'] ?? null, fn ($q, $x) => $q->where('record_date', '<=', $x))
            ->orderBy('silisda_records.id')->paginate((int) ($v['per_halaman'] ?? 50), ['report_no', 'module', 'category', 'record_date', 'personnel', 'silisda_records.lat', 'silisda_records.lon', 'source', 'villages.code']);
        Audit::log('api_read', 'reports');

        return response()->json(['data' => collect($p->items())->map(fn ($a) => ['nomor' => $a->report_no, 'modul' => $a->module, 'kategori' => $a->category, 'tanggal' => substr((string) $a->record_date, 0, 10), 'kode_wilayah' => $a->code, 'personel' => $a->personnel, 'lat' => $a->lat === null ? null : (float) $a->lat, 'lon' => $a->lon === null ? null : (float) $a->lon, 'sumber' => $a->source]),
            'meta' => ['halaman' => $p->currentPage(), 'total_halaman' => $p->lastPage(), 'total' => $p->total()]]);
    }

    public function submit(Request $r, ReportService $service)
    {
        $categories = config('laporan.categories');
        $r->validate(['category' => ['required', Rule::in(array_keys($categories))]]);
        $optional = in_array($r->input('category'), ['gangguan', 'darurat'], true);
        $v = $r->validate(PortalController::rules($optional) + ReportEvidence::rules(! $optional));
        $member = DB::table('members')->where('id', $r->user()->member_id)->where('active', true)->first() ?? abort(403);
        $files = array_map(fn ($f) => ['path' => $f->getRealPath(), 'name' => $f->getClientOriginalName(), 'meta' => ['member_id' => $member->id, 'source' => 'api']], $r->file('attachments', []));
        $c = $categories[$r->input('category')];
        $res = $service->create($c['module'], PortalController::payload($r->input('category'), $c, $v, $member, 'api'), $files);

        return response()->json(['nomor' => $res['report_no'], 'status' => 'menunggu'], $res['created'] ? 201 : 200);
    }

    public function myReports(Request $r)
    {
        return response()->json(['data' => DB::table('silisda_records')->where('member_id', $r->user()->member_id)->orderByDesc('id')->limit(100)->get(['report_no', 'title', 'verify_status', 'verify_note', 'record_date'])]);
    }
}

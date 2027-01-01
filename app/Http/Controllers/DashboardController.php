<?php

namespace App\Http\Controllers;

use App\Support\Access;
use App\Support\IksRubric;
use App\Support\Ipm;
use App\Support\Stats;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DashboardController extends Controller
{
    /** Tamu melihat layanan publik; akun yang masuk melewati pemeriksaan yang sama seperti halaman petugas. */
    public function front(Request $r)
    {
        if ($r->user()) {
            return $this->home($r);
        }

        return view('publik.home', ['articles' => EducationController::published()->orderByDesc('published_at')->limit(3)->get(), 'villages' => DB::table('villages')->where('active', true)->count(), 'districts' => DB::table('districts')->count()]);
    }

    public function home(Request $r)
    {
        if (Gate::allows('member-portal')) {
            return redirect()->route('portal.home');
        }
        if ($r->user()->role === 'posyandu') {
            return redirect()->route('posyandu.recap');
        }
        Gate::authorize('use-silisda');
        [$stats, $filter] = $this->stats($r);
        $iks = Access::scoped('silisda_iks_reviews')->where('status', 'accepted')->orderByDesc('period')->limit(500)->get(['measures', 'period', 'rubric']);
        $latest = $iks->first()?->period;
        $scores = $iks->where('period', $latest)->map(fn ($a) => IksRubric::score(json_decode($a->measures, true) ?? [], IksRubric::weightsFor($a->rubric)))->filter(fn ($s) => $s !== null);
        $byDistrict = in_array($r->user()->role, ['desa', 'kepala_pelaksana'], true) || $filter['village'] || $filter['district'] ? 'village' : 'district';

        return view('dashboard', [
            's' => $stats->summary(), 'monthly' => $stats->monthly(), 'regions' => $stats->regions($byDistrict), 'byDistrict' => $byDistrict, 'filter' => $filter,
            'cases' => [(clone $open = Access::scoped('silisda_cases')->whereNull('outcome'))->count(), $open->where('due_on', '<', now()->toDateString())->count()],
            'ipm' => Gate::allows('view-ipm') ? $this->ipm() : null,
            'iks' => $scores->isNotEmpty() ? ['avg' => round($scores->avg(), 1), 'n' => $scores->count(), 'period' => substr($latest, 0, 7)] : null,
            'recent' => $stats->records()->join('villages', 'villages.id', '=', 'silisda_records.village_id')->orderByDesc('silisda_records.id')->limit(8)->get(['silisda_records.id', 'report_no', 'title', 'verify_status', 'source', 'villages.name as village_name', 'silisda_records.created_at']),
            'districts' => Access::villages()->get()->unique('district_id')->sortBy('district_name')->values(), 'villages' => Access::options(),
        ]);
    }

    /** Layar besar ruang kendali; datanya diperbarui berkala oleh silisda-app.js. */
    public function screen()
    {
        return view('ultimate.screen');
    }

    public function feed(Request $r)
    {
        [$stats] = $this->stats($r);
        $s = $stats->summary();
        $cases = $stats->records()->whereIn('module', ['aduan', 'kedaruratan'])->where('handling_status', '<>', 'selesai')->where('verify_status', '<>', 'ditolak')
            ->join('villages', 'villages.id', '=', 'silisda_records.village_id')
            ->orderByRaw("case priority when 'kritis' then 0 when 'tinggi' then 1 when 'sedang' then 2 else 3 end")->orderByDesc('silisda_records.id')->limit(10)
            ->get(['silisda_records.id', 'report_no', 'title', 'priority', 'handling_status', 'verify_status', 'villages.name as village']);
        $recent = $stats->records()->join('villages', 'villages.id', '=', 'silisda_records.village_id')->orderByDesc('silisda_records.id')->limit(10)
            ->get(['silisda_records.id', 'report_no', 'title', 'verify_status', 'source', 'villages.name as village', 'silisda_records.created_at']);
        $duty = Access::scoped('silisda_assignments')->where('status', 'issued')->where('duty_date', now()->toDateString())->pluck('silisda_assignments.id');

        return response()->json([
            'at' => now()->format('H.i.s'),
            'metrics' => ['Anggota aktif' => $s['active'], 'Kegiatan terverifikasi' => $s['activities'], 'Menunggu verifikasi' => $s['pending'], 'Kasus terbuka' => $s['open_cases'], 'Poskamling aktif' => $s['posts_active'], 'Personel bertugas hari ini' => DB::table('silisda_attendance')->whereIn('assignment_id', $duty)->where('presence', '<>', 'absent')->count()],
            'cases' => $cases, 'recent' => $recent, 'labels' => ['verify' => config('laporan.verify'), 'handling' => config('laporan.handling')],
        ]);
    }

    private function stats(Request $r): array
    {
        $v = $r->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d|after_or_equal:from', 'district' => 'nullable|integer', 'village' => 'nullable|integer']);
        [$from, $to] = Stats::period($v['from'] ?? null, $v['to'] ?? null);
        $ids = Access::villages()->when($v['district'] ?? null, fn ($q, $d) => $q->where('villages.district_id', $d))->when($v['village'] ?? null, fn ($q, $d) => $q->where('villages.id', $d))->pluck('villages.id')->all();

        return [new Stats($ids, $from, $to), ['from' => $from, 'to' => $to, 'district' => $v['district'] ?? null, 'village' => $v['village'] ?? null]];
    }

    private function ipm(): ?object
    {
        $r = Ipm::current();

        return $r ? (object) ['id' => $r->id, 'total' => count(Ipm::indicators(json_decode($r->instrument_snapshot, true))), 'filled' => DB::table('silisda_ipm_answers')->where('report_id', $r->id)->count()] : null;
    }
}

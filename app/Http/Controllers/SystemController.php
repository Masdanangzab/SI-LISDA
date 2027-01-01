<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use App\Support\Access;
use App\Support\Audit;
use App\Support\IksRubric;
use App\Support\Stats;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SystemController extends Controller
{
    /** Sasaran kinerja yang realisasinya dihitung langsung dari data. */
    public const TARGETS = ['activities' => 'Kegiatan terverifikasi', 'training' => 'Peningkatan kapasitas terverifikasi', 'active' => 'Anggota aktif terdata', 'posts_active' => 'Poskamling aktif', 'villages_reporting' => 'Desa/kelurahan yang melapor'];

    public function audit(Request $r)
    {
        $v = $r->validate(['user' => 'nullable|integer', 'resource' => 'nullable|string|max:50', 'action' => 'nullable|string|max:60', 'from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d']);
        $items = DB::table('silisda_audit')->leftJoin('users', 'users.id', '=', 'silisda_audit.user_id')
            ->when($v['user'] ?? null, fn ($q, $x) => $q->where('user_id', $x))->when($v['resource'] ?? null, fn ($q, $x) => $q->where('resource', $x))->when($v['action'] ?? null, fn ($q, $x) => $q->where('action', $x))
            ->when($v['from'] ?? null, fn ($q, $x) => $q->where('silisda_audit.created_at', '>=', $x))->when($v['to'] ?? null, fn ($q, $x) => $q->where('silisda_audit.created_at', '<=', $x.' 23:59:59'))
            ->orderByDesc('silisda_audit.id')->paginate(50, ['silisda_audit.*', 'users.name', 'users.role'])->withQueryString();

        return view('admin.audit', ['items' => $items, 'users' => DB::table('users')->orderBy('name')->get(['id', 'name']), 'resources' => DB::table('silisda_audit')->distinct()->orderBy('resource')->pluck('resource')]);
    }

    public function notifications()
    {
        $items = DB::table('silisda_notifications')->where('user_id', auth()->id())->orderByDesc('id')->paginate(30);

        return view('silisda.notifications', compact('items'));
    }

    public function openNotification(int $id)
    {
        $n = DB::table('silisda_notifications')->where('id', $id)->where('user_id', auth()->id())->first() ?? abort(404);
        DB::table('silisda_notifications')->where('id', $id)->whereNull('read_at')->update(['read_at' => now()]);

        if ($n->record_id === null) {
            // Pengingat bulanan; yang dikirim awal bulan menyangkut bulan sebelumnya.
            $at = CarbonImmutable::parse($n->created_at);

            return redirect()->route('posyandu.recap', ['month' => ($at->day < 25 ? $at->subMonthNoOverflow() : $at)->format('Y-m')]);
        }

        return redirect()->route(auth()->user()->member_id ? 'portal.report' : 'reports.show', $n->record_id);
    }

    public function readAll()
    {
        DB::table('silisda_notifications')->where('user_id', auth()->id())->whereNull('read_at')->update(['read_at' => now()]);

        return back();
    }

    public function indexConfig()
    {
        return view('admin.index-config', ['items' => DB::table('silisda_index_configs')->leftJoin('users', 'users.id', '=', 'created_by')->leftJoin('users as a', 'a.id', '=', 'approved_by')->orderByDesc('silisda_index_configs.id')->get(['silisda_index_configs.*', 'users.name as creator', 'a.name as approver']), 'metrics' => IksRubric::METRICS, 'active' => IksRubric::active()]);
    }

    public function indexSave(Request $r)
    {
        $rules = ['version' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:silisda_index_configs,version', Rule::notIn([IksRubric::VERSION])], 'note' => 'required|string|min:5|max:500', 'weights' => 'required|array:'.implode(',', array_keys(IksRubric::METRICS))];
        foreach (array_keys(IksRubric::METRICS) as $k) {
            $rules["weights.$k"] = 'required|integer|between:0,100';
        }
        $v = $r->validate($rules);
        $weights = array_map('intval', $v['weights']);
        if (array_sum($weights) !== 100) {
            throw ValidationException::withMessages(['weights' => 'Jumlah bobot harus 100. Saat ini '.array_sum($weights).'.']);
        }
        $id = DB::table('silisda_index_configs')->insertGetId(['version' => $v['version'], 'weights' => json_encode($weights), 'note' => $v['note'], 'created_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
        Audit::log('created', 'index_config', $id);

        return back()->with('ok', 'Rancangan bobot disimpan. Pimpinan atau administrator lain harus menyetujuinya sebelum dipakai.');
    }

    public function indexApprove(int $id)
    {
        DB::transaction(function () use ($id) {
            $c = DB::table('silisda_index_configs')->where('id', $id)->lockForUpdate()->first() ?? abort(404);
            abort_unless($c->status === 'draft', 409);
            abort_if((int) $c->created_by === (int) auth()->id(), 403, 'Bobot harus disetujui oleh orang lain, bukan pengusulnya.');
            DB::table('silisda_index_configs')->where('status', 'disetujui')->update(['status' => 'diganti', 'updated_at' => now()]);
            DB::table('silisda_index_configs')->where('id', $id)->update(['status' => 'disetujui', 'approved_by' => auth()->id(), 'approved_at' => now(), 'updated_at' => now()]);
            Audit::log('approved', 'index_config', $id);
        });

        return back()->with('ok', 'Bobot indeks disetujui dan berlaku untuk penilaian baru.');
    }

    public function performance(Request $r)
    {
        $v = $r->validate(['year' => 'nullable|integer|between:2000,2100']);
        $year = (int) ($v['year'] ?? now()->year);
        $stats = new Stats(Access::villageIds()->pluck('villages.id')->all(), $year.'-01-01', $year.'-12-31');
        $s = $stats->summary();
        $real = ['activities' => $s['activities'], 'training' => $s['training'], 'active' => $s['active'], 'posts_active' => $s['posts_active'], 'villages_reporting' => $stats->inPeriod('kegiatan')->where('verify_status', 'terverifikasi')->distinct()->count('silisda_records.village_id')];
        $regions = $stats->regions('village');
        $need = array_values(array_filter($regions, fn ($x) => $x['activities'] === 0 || $x['training'] === 0 || $x['members'] === 0));

        return view('admin.performance', ['year' => $year, 'real' => $real, 'targets' => DB::table('silisda_targets')->where('year', $year)->get()->keyBy('metric'), 'labels' => self::TARGETS, 'need' => $need, 'totalVillages' => count($regions), 'evidence' => DB::table('silisda_documents')->where('year', $year)->whereNull('purged_at')->groupBy('status')->select('status', DB::raw('count(*) as n'))->pluck('n', 'status')]);
    }

    public function targetSave(Request $r)
    {
        $v = $r->validate(['year' => 'required|integer|between:2000,2100', 'metric' => ['required', Rule::in(array_keys(self::TARGETS))], 'target' => 'required|integer|min:1|max:10000000', 'basis' => 'required|string|min:5|max:300']);
        DB::table('silisda_targets')->updateOrInsert(['year' => $v['year'], 'metric' => $v['metric']], ['target' => $v['target'], 'basis' => $v['basis'], 'created_by' => auth()->id(), 'updated_at' => now(), 'created_at' => now()]);
        Audit::log('target_saved', 'performance', (int) $v['year']);

        return back()->with('ok', 'Sasaran tersimpan.');
    }

    public function villageToggle(int $id)
    {
        DB::transaction(function () use ($id) {
            $v = DB::table('villages')->where('id', $id)->lockForUpdate()->first() ?? abort(404);
            DB::table('villages')->where('id', $id)->update(['active' => ! $v->active, 'updated_at' => now()]);
            DB::table('silisda_wilayah_corrections')->insert(['village_id' => $id, 'user_id' => auth()->id(), 'before' => json_encode(['active' => (bool) $v->active]), 'after' => json_encode(['active' => ! $v->active]), 'reason' => 'Perubahan status wilayah', 'created_at' => now()]);
            Audit::log($v->active ? 'deactivated' : 'activated', 'village', $id);
        });

        return back()->with('ok', 'Status wilayah diperbarui. Data lama tetap tersimpan.');
    }

    /** Token untuk pertukaran data; hanya ditampilkan satu kali. */
    public function tokens()
    {
        return view('admin.tokens', ['items' => DB::table('personal_access_tokens')->join('users', 'users.id', '=', 'tokenable_id')->orderByDesc('personal_access_tokens.id')->get(['personal_access_tokens.id', 'personal_access_tokens.name', 'abilities', 'last_used_at', 'expires_at', 'users.name as owner', 'users.role']), 'users' => \App\Models\User::where('active', true)->whereNull('member_id')->orderBy('name')->get(['id', 'name', 'role'])]);
    }

    public function tokenCreate(Request $r)
    {
        $v = $r->validate(['user_id' => 'required|integer', 'name' => 'required|string|max:100', 'abilities' => 'required|array|min:1', 'abilities.*' => Rule::in(['statistik:baca', 'wilayah:baca', 'laporan:baca']), 'days' => 'required|integer|between:1,365']);
        $user = \App\Models\User::where('active', true)->whereNull('member_id')->findOrFail($v['user_id']);
        $token = $user->createToken($v['name'], $v['abilities'], now()->addDays((int) $v['days']));
        Audit::log('token_created', 'user', $user->id);

        return back()->with('reveal', 'Token API (hanya ditampilkan sekali): '.$token->plainTextToken);
    }

    public function tokenRevoke(int $id)
    {
        DB::table('personal_access_tokens')->where('id', $id)->delete() ?: abort(404);
        Audit::log('token_revoked', 'token', $id);

        return back()->with('ok', 'Token dicabut.');
    }
}

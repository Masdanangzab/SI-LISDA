<?php

namespace App\Http\Controllers;

use App\Support\Access;
use App\Support\Audit;
use App\Support\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Posyandu, jadwal, organisasi, dan pemerataan pelatihan. */
class OpsController extends Controller
{
    public const DAYS = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    public const SCHEDULE_KINDS = ['ronda' => 'Ronda poskamling', 'piket' => 'Piket', 'posyandu' => 'Posyandu'];

    public const POSITIONS = ['kepala_satlinmas' => 'Kepala Satlinmas', 'kepala_pelaksana' => 'Kepala Pelaksana', 'komandan_regu' => 'Komandan Regu', 'wakil_komandan_regu' => 'Wakil Komandan Regu'];

    public function posyandu()
    {
        $items = Access::scoped('silisda_posyandu')->join('villages', 'villages.id', '=', 'village_id')->orderBy('silisda_posyandu.name')
            ->paginate(30, ['silisda_posyandu.*', 'villages.name as village_name', DB::raw("(select count(*) from silisda_records r where r.posyandu_id=silisda_posyandu.id and r.archived_at is null and r.verify_status='terverifikasi') as supports")]);

        return view('ops.posyandu', ['items' => $items, 'villages' => Access::options()]);
    }

    public function posyanduSave(Request $r, ?int $id = null)
    {
        $v = $r->validate(['village_id' => 'required|integer', 'name' => ['required', 'string', 'max:150', Rule::unique('silisda_posyandu')->where('village_id', $r->input('village_id'))->ignore($id)], 'address' => 'nullable|string|max:250', 'lat' => 'nullable|required_with:lon|numeric|between:-90,90', 'lon' => 'nullable|required_with:lat|numeric|between:-180,180', 'active' => 'required|boolean']);
        Access::village((int) $v['village_id']);
        if ($id) {
            Access::scoped('silisda_posyandu')->where('silisda_posyandu.id', $id)->first() ?? abort(404);
            DB::table('silisda_posyandu')->where('id', $id)->update($v + ['updated_at' => now()]);
        } else {
            $id = DB::table('silisda_posyandu')->insertGetId($v + ['created_at' => now(), 'updated_at' => now()]);
        }
        Audit::log('saved', 'posyandu', $id);

        return back()->with('ok', 'Data Posyandu tersimpan.');
    }

    public function schedules(Request $r)
    {
        $v = $r->validate(['kind' => ['nullable', Rule::in(array_keys(self::SCHEDULE_KINDS))], 'village' => 'nullable|integer', 'from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d|after_or_equal:from']);
        $items = Access::scoped('silisda_schedules')->join('villages', 'villages.id', '=', 'silisda_schedules.village_id')
            ->leftJoin('silisda_records', 'silisda_records.id', '=', 'silisda_schedules.record_id')->leftJoin('silisda_posyandu', 'silisda_posyandu.id', '=', 'silisda_schedules.posyandu_id')
            ->when($v['kind'] ?? null, fn ($q, $k) => $q->where('kind', $k))->when($v['village'] ?? null, fn ($q, $k) => $q->where('silisda_schedules.village_id', $k))
            // Jadwal mingguan berlaku terus, jadi selalu tampil.
            ->when($v['from'] ?? null, fn ($q, $d) => $q->where(fn ($q) => $q->whereNull('on_date')->orWhere('on_date', '>=', $d)))->when($v['to'] ?? null, fn ($q, $d) => $q->where(fn ($q) => $q->whereNull('on_date')->orWhere('on_date', '<=', $d)))
            ->orderBy('weekday')->orderBy('on_date')->orderBy('start_time')->paginate(30, ['silisda_schedules.*', 'villages.name as village_name', 'silisda_records.title as post_name', 'silisda_posyandu.name as posyandu_name'])->withQueryString();
        $names = DB::table('silisda_schedule_members')->join('members', 'members.id', '=', 'member_id')->whereIn('schedule_id', $items->pluck('id'))->get(['schedule_id', 'members.name'])->groupBy('schedule_id');

        return view('ops.schedules', ['items' => $items, 'names' => $names, 'villages' => Access::options(),
            'posts' => Access::scoped('silisda_records')->where('module', 'poskamling')->whereNull('archived_at')->orderBy('title')->get(['id', 'title', 'village_id']),
            'posyandu' => Access::scoped('silisda_posyandu')->where('active', true)->orderBy('name')->get(['id', 'name', 'village_id']),
            'members' => Access::scoped('members')->where('active', true)->orderBy('name')->limit(1000)->get(['id', 'name', 'village_id'])]);
    }

    public function scheduleSave(Request $r)
    {
        $v = $r->validate(['village_id' => 'required|integer', 'kind' => ['required', Rule::in(array_keys(self::SCHEDULE_KINDS))], 'title' => 'required|string|max:150', 'record_id' => 'nullable|required_if:kind,ronda|integer', 'posyandu_id' => 'nullable|required_if:kind,posyandu|integer',
            'weekday' => 'nullable|required_without:on_date|integer|between:1,7', 'on_date' => 'nullable|date_format:Y-m-d', 'start_time' => 'required|date_format:H:i', 'end_time' => 'required|date_format:H:i|different:start_time', 'members' => 'nullable|array|max:50', 'members.*' => 'integer|distinct']);
        $village = Access::village((int) $v['village_id'])->id;
        if ($v['record_id'] ?? null) {
            abort_unless(DB::table('silisda_records')->where('id', $v['record_id'])->where('module', 'poskamling')->where('village_id', $village)->exists(), 404);
        }
        if ($v['posyandu_id'] ?? null) {
            abort_unless(DB::table('silisda_posyandu')->where('id', $v['posyandu_id'])->where('village_id', $village)->exists(), 404);
        }
        $members = $v['members'] ?? [];
        unset($v['members']);
        abort_unless(DB::table('members')->whereIn('id', $members)->where('village_id', $village)->where('active', true)->count() === count($members), 404);
        if ($v['on_date'] ?? null) {
            $v['weekday'] = null;
        }
        DB::transaction(function () use ($v, $members) {
            $id = DB::table('silisda_schedules')->insertGetId($v + ['created_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
            DB::table('silisda_schedule_members')->insert(array_map(fn ($m) => ['schedule_id' => $id, 'member_id' => $m], $members));
            Audit::log('created', 'schedule', $id);
        });

        return back()->with('ok', 'Jadwal tersimpan.');
    }

    public function scheduleDelete(int $id)
    {
        Access::scoped('silisda_schedules')->where('silisda_schedules.id', $id)->first() ?? abort(404);
        DB::table('silisda_schedules')->where('id', $id)->delete();
        Audit::log('deleted', 'schedule', $id);

        return back()->with('ok', 'Jadwal dihapus.');
    }

    public function organization(Request $r)
    {
        $v = $r->validate(['village' => 'nullable|integer']);
        $villages = Access::options();
        $selected = (int) ($v['village'] ?? $villages->first()?->id ?? 0);
        if ($selected) {
            Access::village($selected);
        }
        $strength = DB::table('villages')->whereIn('villages.id', Access::villageIds())->join('districts', 'districts.id', '=', 'villages.district_id')
            ->leftJoin('members', fn ($j) => $j->on('members.village_id', '=', 'villages.id')->where('members.active', true))->leftJoin('silisda_team_members', 'silisda_team_members.member_id', '=', 'members.id')
            ->groupBy('districts.id', 'districts.name')->orderBy('districts.name')->get(['districts.name', DB::raw('count(distinct members.id) as total'), DB::raw("count(distinct case when members.gender='P' then members.id end) as women"), DB::raw('count(distinct silisda_team_members.member_id) as in_team')]);

        return view('ops.organization', ['villages' => $villages, 'selected' => $selected, 'strength' => $strength,
            'current' => DB::table('silisda_positions')->where('village_id', $selected)->whereNull('end_on')->orderBy('start_on')->get(),
            'past' => DB::table('silisda_positions')->where('village_id', $selected)->whereNotNull('end_on')->orderByDesc('end_on')->limit(50)->get(),
            'teams' => DB::table('silisda_teams')->leftJoin('silisda_team_members', 'team_id', '=', 'silisda_teams.id')->leftJoin('members', fn ($j) => $j->on('members.id', '=', 'member_id')->where('members.active', true))->where('silisda_teams.village_id', $selected)->orderBy('label')->get(['label', 'members.name', 'silisda_team_members.position'])->groupBy('label'),
            'members' => DB::table('members')->where('village_id', $selected)->where('active', true)->orderBy('name')->get(['id', 'name'])]);
    }

    public function positionSave(Request $r)
    {
        $v = $r->validate(['village_id' => 'required|integer', 'title' => ['required', Rule::in(array_keys(self::POSITIONS))], 'member_id' => 'nullable|integer', 'holder_name' => 'nullable|required_without:member_id|string|max:150', 'duty_area' => 'nullable|string|max:200', 'sk_number' => 'nullable|string|max:150', 'start_on' => 'required|date_format:Y-m-d']);
        Access::village((int) $v['village_id']);
        if ($v['member_id'] ?? null) {
            $v['holder_name'] = DB::table('members')->where('id', $v['member_id'])->where('village_id', $v['village_id'])->where('active', true)->value('name') ?? abort(404);
        }
        DB::transaction(function () use ($v) {
            DB::table('villages')->where('id', $v['village_id'])->lockForUpdate()->first();
            if (in_array($v['title'], ['kepala_satlinmas', 'kepala_pelaksana'], true)) {
                // Satu pemegang jabatan per desa; pemegang lama masuk riwayat.
                DB::table('silisda_positions')->where('village_id', $v['village_id'])->where('title', $v['title'])->whereNull('end_on')->update(['end_on' => $v['start_on'], 'updated_at' => now()]);
            }
            $id = DB::table('silisda_positions')->insertGetId($v + ['created_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
            Audit::log('created', 'position', $id);
        });

        return back()->with('ok', 'Jabatan tersimpan.');
    }

    public function positionEnd(int $id)
    {
        Access::scoped('silisda_positions')->where('silisda_positions.id', $id)->whereNull('end_on')->first() ?? abort(404);
        DB::table('silisda_positions')->where('id', $id)->update(['end_on' => now()->toDateString(), 'updated_at' => now()]);
        Audit::log('ended', 'position', $id);

        return back()->with('ok', 'Masa jabatan diakhiri dan masuk riwayat.');
    }

    /** Pemerataan pembinaan: desa dengan anggota yang belum pernah tercatat hadir pada pelatihan terverifikasi. */
    public function training(Request $r)
    {
        $v = $r->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d|after_or_equal:from']);
        $range = fn ($q) => $q->when($v['from'] ?? null, fn ($q, $d) => $q->where('record_date', '>=', $d))->when($v['to'] ?? null, fn ($q, $d) => $q->where('record_date', '<=', $d));
        $trained = DB::table('silisda_participants')->join('silisda_records', 'silisda_records.id', '=', 'record_id')->where('module', 'kapasitas')->where('verify_status', 'terverifikasi')->where('presence', 'hadir')->tap($range)->select('silisda_participants.member_id')->distinct();
        $rows = DB::table('villages')->whereIn('villages.id', Access::villageIds())->join('districts', 'districts.id', '=', 'villages.district_id')
            ->leftJoin('members', fn ($j) => $j->on('members.village_id', '=', 'villages.id')->where('members.active', true))->leftJoinSub($trained, 't', 't.member_id', '=', 'members.id')
            ->groupBy('villages.id', 'villages.name', 'districts.name')->orderBy('districts.name')->orderBy('villages.name')->get(['villages.name', 'districts.name as district', DB::raw('count(members.id) as members'), DB::raw('count(t.member_id) as trained')]);
        $themes = Access::scoped('silisda_records')->where('module', 'kapasitas')->whereNull('archived_at')->where('verify_status', 'terverifikasi')->tap($range)->select('details->jenis as jenis', DB::raw('count(*) as n'))->groupBy('details->jenis')->pluck('n', 'jenis');

        $scores = Access::scoped('silisda_records')->join('silisda_participants', 'record_id', '=', 'silisda_records.id')->where('module', 'kapasitas')->whereNull('archived_at')->where('verify_status', 'terverifikasi')->whereNotNull('score_after')->tap($range)
            ->first([DB::raw('count(*) as n'), DB::raw('avg(score_before) as sebelum'), DB::raw('avg(score_after) as sesudah')]);

        return view('ops.training', compact('rows', 'themes', 'scores'));
    }

    public function assignmentLetter(int $id)
    {
        $a = Access::scoped('silisda_assignments')->join('villages', 'villages.id', '=', 'village_id')->where('silisda_assignments.id', $id)->whereIn('status', ['issued', 'closed'])->first(['silisda_assignments.*', 'villages.name as village_name']) ?? abort(404);
        Audit::log('export_pdf', 'assignment', $id);

        return Pdf::response('pdf.assignment', ['a' => $a, 'people' => DB::table('silisda_attendance')->join('members', 'members.id', '=', 'member_id')->where('assignment_id', $id)->orderBy('members.name')->get(['members.name', 'members.position', 'members.reg_no', 'presence', 'checkin_at'])], 'surat-tugas-'.$id);
    }
}

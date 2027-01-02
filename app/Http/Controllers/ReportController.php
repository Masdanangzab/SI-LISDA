<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use App\Support\Access;
use App\Support\Audit;
use App\Support\Cadres;
use App\Support\Pdf;
use App\Support\Scope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Halaman laporan tunggal yang sama untuk kiriman web, portal, API, dan WhatsApp. */
class ReportController extends Controller
{
    public function index(Request $r)
    {
        $v = $r->validate([
            'q' => 'nullable|string|max:100', 'village' => 'nullable|integer', 'status' => ['nullable', Rule::in(array_keys(config('laporan.verify')))],
            'source' => ['nullable', Rule::in(array_keys(config('laporan.sources')))], 'module' => ['nullable', Rule::in(array_keys(config('silisda.modules')))],
            'from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d',
        ]);
        $items = Access::scoped('silisda_records')->whereNull('archived_at')
            ->join('villages', 'villages.id', '=', 'silisda_records.village_id')->leftJoin('members', 'members.id', '=', 'silisda_records.member_id')
            ->when($v['q'] ?? null, fn ($q, $t) => $q->where(fn ($q) => $q->where('report_no', $t)->orWhere('title', 'like', '%'.addcslashes($t, '%_\\').'%')))
            ->when($v['village'] ?? null, fn ($q, $t) => $q->where('silisda_records.village_id', $t))
            ->when($v['status'] ?? null, fn ($q, $t) => $q->where('verify_status', $t))
            ->when($v['source'] ?? null, fn ($q, $t) => $q->where('source', $t))
            ->when($v['module'] ?? null, fn ($q, $t) => $q->where('module', $t))
            ->when($v['from'] ?? null, fn ($q, $t) => $q->where('record_date', '>=', $t))
            ->when($v['to'] ?? null, fn ($q, $t) => $q->where('record_date', '<=', $t))
            ->select('silisda_records.id', 'report_no', 'title', 'module', 'record_date', 'source', 'verify_status', 'priority', 'loc_flag', 'silisda_records.lat', 'villages.name as village_name', 'members.name as member_name')
            ->orderByDesc('silisda_records.id')->paginate(30)->withQueryString();

        return view('reports.index', ['items' => $items, 'villages' => Access::options()]);
    }

    public function show(int $id, ReportService $service)
    {
        $item = $this->find($id);
        $user = auth()->user();
        $meta = config('silisda.modules')[$item->module];
        $canVerify = Gate::allows('verify-reports') && ! ReportService::isOwn($item, $user) && $item->verify_status === 'menunggu' && ! $item->archived_at;
        $canEdit = Gate::allows('edit-module', $item->module) && ! $item->archived_at;
        $attachments = Gate::allows('view-evidence') ? DB::table('silisda_documents')->where('record_id', $id)->orderBy('id')->get() : collect();
        $participants = $user->role !== 'posyandu' && in_array($item->module, ['kegiatan', 'kapasitas', 'posyandu'], true)
            ? DB::table('silisda_participants')->join('members', 'members.id', '=', 'silisda_participants.member_id')->where('record_id', $id)->orderBy('members.name')->get(['silisda_participants.*', 'members.name']) : null;
        $candidates = $participants !== null && $canEdit
            ? Access::scoped('members')->where('active', true)->when($item->module !== 'kapasitas', fn ($q) => $q->where('members.village_id', $item->village_id))->whereNotIn('members.id', $participants->pluck('member_id'))->orderBy('name')->limit(500)->get(['members.id', 'members.name']) : collect();

        return view('reports.show', [
            'item' => $item, 'meta' => $meta, 'details' => json_decode($item->details, true) ?? [],
            'attachments' => $attachments, 'cadres' => in_array($item->module, Cadres::MODULES, true) ? Cadres::names($id) : null, 'participants' => $participants, 'candidates' => $candidates,
            'moves' => $item->module === 'sarpras' ? DB::table('silisda_asset_moves')->leftJoin('villages', 'villages.id', '=', 'to_village_id')->where('record_id', $id)->orderByDesc('moved_on')->get(['silisda_asset_moves.*', 'villages.name as to_name']) : null,
            'schedules' => $item->module === 'poskamling' ? DB::table('silisda_schedules')->where('record_id', $id)->orderBy('weekday')->get() : null,
            'related' => $item->module === 'poskamling' ? DB::table('silisda_records')->where('post_id', $id)->whereNull('archived_at')->orderByDesc('record_date')->limit(20)->get(['id', 'report_no', 'title', 'record_date', 'verify_status']) : null,
            'revisions' => DB::table('silisda_record_revisions')->leftJoin('users', 'users.id', '=', 'silisda_record_revisions.user_id')->leftJoin('members', 'members.id', '=', 'silisda_record_revisions.member_id')->where('record_id', $id)->orderByDesc('silisda_record_revisions.id')->get(['silisda_record_revisions.*', 'users.name as user_name', 'members.name as member_name']),
            'followups' => DB::table('silisda_followups')->leftJoin('users', 'users.id', '=', 'silisda_followups.user_id')->where('record_id', $id)->orderByDesc('silisda_followups.id')->get(['silisda_followups.*', 'users.name as user_name']),
            'media' => DB::table('silisda_wa_media')->where('record_id', $id)->whereIn('status', ['menunggu', 'gagal'])->get(['status', 'error']),
            'similar' => $canVerify ? $service->similar($item) : collect(),
            'canVerify' => $canVerify, 'canEdit' => $canEdit,
            'canFollow' => in_array($item->module, ['aduan', 'kedaruratan'], true) && $item->handling_status !== 'selesai' && $canEdit,
            'villages' => $item->module === 'sarpras' ? Access::options() : collect(),
        ]);
    }

    public function verify(Request $r, int $id, ReportService $service)
    {
        $v = $r->validate(['status' => 'required|in:terverifikasi,perbaikan,ditolak', 'note' => 'nullable|required_unless:status,terverifikasi|string|min:3|max:500', 'lanjut' => 'nullable|boolean'], ['note.required_unless' => 'Tulis alasan agar pelapor tahu yang harus diperbaiki.']);
        $service->verify($id, $v['status'], $v['note'] ?? 'Diperiksa dan disetujui.', $r->user());
        if (! ($v['lanjut'] ?? false)) {
            return back()->with('ok', 'Hasil pemeriksaan tersimpan.');
        }
        $u = $r->user();
        $next = Access::scoped('silisda_records')->whereNull('archived_at')->where('verify_status', 'menunggu')->where('silisda_records.id', '<>', $id)->when($u->role === 'posyandu', fn ($q) => $q->whereIn('module', Cadres::MODULES))
            ->where(fn ($q) => $q->whereNull('created_by')->orWhere('created_by', '<>', $u->id))->orderBy('silisda_records.id')->value('silisda_records.id');

        return $next
            ? redirect()->route('reports.show', $next)->with('ok', 'Hasil pemeriksaan tersimpan. Ini laporan berikutnya yang menunggu.')
            : redirect()->route('reports.index')->with('ok', 'Hasil pemeriksaan tersimpan. Semua laporan sudah diperiksa.');
    }

    public function followUp(Request $r, int $id, ReportService $service)
    {
        Gate::authorize('edit-module', $this->find($id)->module);
        $v = $r->validate(['status' => ['required', Rule::in(array_keys(config('laporan.handling')))], 'note' => 'required|string|min:3|max:1000', 'agency' => 'nullable|string|max:150'] + \App\Support\ReportEvidence::rules());
        $files = array_map(fn ($f) => ['path' => $f->getRealPath(), 'name' => $f->getClientOriginalName()], $r->file('attachments', []));
        $service->followUp($id, $v['status'], $v['note'], $v['agency'] ?? null, $files, $r->user());

        return back()->with('ok', 'Tindak lanjut tercatat.');
    }

    /** Identitas pelapor terenkripsi; setiap pembukaan dicatat. */
    public function reporter(int $id)
    {
        $item = $this->find($id);
        abort_unless(in_array(auth()->user()->role, ['admin', 'kabupaten'], true) && $item->reporter, 404);
        Audit::log('reporter_viewed', $item->module, $id);

        return back()->with('reveal', 'Identitas pelapor: '.Crypt::decryptString($item->reporter));
    }

    public function participant(Request $r, int $id)
    {
        $item = $this->find($id);
        Gate::authorize('edit-module', $item->module);
        abort_unless(in_array($item->module, ['kegiatan', 'kapasitas', 'posyandu'], true) && ! $item->archived_at, 409);
        $v = $r->validate(['members' => 'required|array|min:1|max:100', 'members.*' => 'integer|distinct', 'presence' => 'required|in:hadir,tidak_hadir,izin', 'competency' => 'nullable|string|max:150', 'valid_until' => 'nullable|date_format:Y-m-d']);
        $ids = Access::scoped('members')->where('active', true)->whereIn('members.id', $v['members'])->pluck('members.id');
        abort_unless($ids->count() === count($v['members']), 404);
        DB::transaction(function () use ($ids, $v, $id, $item) {
            foreach ($ids as $m) {
                DB::table('silisda_participants')->updateOrInsert(['record_id' => $id, 'member_id' => $m], ['presence' => $v['presence'], 'competency' => $v['competency'] ?? null, 'valid_until' => $v['valid_until'] ?? null, 'updated_at' => now(), 'created_at' => now()]);
            }
            Audit::log('participants_updated', $item->module, $id);
        });

        return back()->with('ok', 'Daftar peserta diperbarui.');
    }

    public function removeParticipant(int $id, int $participant)
    {
        $item = $this->find($id);
        Gate::authorize('edit-module', $item->module);
        $p = DB::table('silisda_participants')->where('record_id', $id)->where('id', $participant)->first() ?? abort(404);
        abort_if($p->certificate_no !== null, 409, 'Peserta sudah memiliki sertifikat.');
        DB::table('silisda_participants')->where('id', $participant)->delete();
        Audit::log('participant_removed', $item->module, $id);

        return back()->with('ok', 'Peserta dihapus dari daftar.');
    }

    public function certificate(int $id, int $participant)
    {
        $item = $this->find($id);
        Gate::authorize('edit-module', $item->module);
        abort_unless($item->module === 'kapasitas' && $item->verify_status === 'terverifikasi', 409, 'Sertifikat hanya untuk pelatihan yang sudah terverifikasi.');
        $p = DB::transaction(function () use ($id, $participant, $item) {
            $p = DB::table('silisda_participants')->where('record_id', $id)->where('id', $participant)->lockForUpdate()->first() ?? abort(404);
            abort_unless($p->presence === 'hadir', 409, 'Peserta tidak tercatat hadir.');
            if (! $p->certificate_no) {
                $p->certificate_no = 'SRT-'.substr($item->report_no, 3).'-'.str_pad((string) $p->id, 4, '0', STR_PAD_LEFT);
                DB::table('silisda_participants')->where('id', $p->id)->update(['certificate_no' => $p->certificate_no, 'updated_at' => now()]);
                Audit::log('certificate_issued', 'participant', $p->id);
            }

            return $p;
        });
        $member = DB::table('members')->where('id', $p->member_id)->first(['name', 'reg_no']);

        return Pdf::response('pdf.certificate', ['item' => $item, 'p' => $p, 'member' => $member, 'details' => json_decode($item->details, true)], 'sertifikat-'.$p->certificate_no, 'A4', 'landscape');
    }

    public function assetMove(Request $r, int $id)
    {
        $item = $this->find($id);
        Gate::authorize('edit-module', 'sarpras');
        abort_unless($item->module === 'sarpras' && ! $item->archived_at, 404);
        $v = $r->validate(['kind' => 'required|in:distribusi,mutasi,pemeliharaan,kebutuhan', 'quantity' => 'required|integer|min:1|max:1000000', 'moved_on' => 'required|date_format:Y-m-d', 'to_village_id' => 'nullable|required_if:kind,distribusi,mutasi|integer', 'note' => 'nullable|string|max:500']);
        if ($v['to_village_id'] ?? null) {
            Access::village((int) $v['to_village_id']);
        }
        DB::transaction(function () use ($v, $id) {
            $stock = (int) (json_decode(DB::table('silisda_records')->where('id', $id)->lockForUpdate()->value('details'), true)['jumlah'] ?? 0);
            $out = (int) DB::table('silisda_asset_moves')->where('record_id', $id)->whereIn('kind', ['distribusi', 'mutasi'])->sum('quantity');
            abort_if(in_array($v['kind'], ['distribusi', 'mutasi'], true) && $out + $v['quantity'] > $stock, 422, 'Jumlah melebihi sisa stok ('.($stock - $out).' unit).');
            DB::table('silisda_asset_moves')->insert($v + ['record_id' => $id, 'created_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
            Audit::log('asset_'.$v['kind'], 'sarpras', $id);
        });

        return back()->with('ok', 'Catatan barang tersimpan.');
    }

    public function pdf(int $id)
    {
        $item = $this->find($id);
        Audit::log('export_pdf', $item->module, $id);

        return Pdf::response('pdf.report', ['item' => $item, 'meta' => config('silisda.modules')[$item->module], 'details' => json_decode($item->details, true) ?? [], 'cadres' => in_array($item->module, Cadres::MODULES, true) ? Cadres::names($id) : null, 'evidence' => DB::table('silisda_documents')->where('record_id', $id)->whereNull('purged_at')->count()], 'laporan-'.$item->report_no);
    }

    private function find(int $id): object
    {
        return Access::scoped('silisda_records')->join('villages', 'villages.id', '=', 'silisda_records.village_id')->join('districts', 'districts.id', '=', 'villages.district_id')
            ->leftJoin('members', 'members.id', '=', 'silisda_records.member_id')->leftJoin('users', 'users.id', '=', 'silisda_records.created_by')->leftJoin('users as v', 'v.id', '=', 'silisda_records.verified_by')
            ->where('silisda_records.id', $id)->when(auth()->user()->role === 'posyandu', fn ($q) => $q->whereIn('silisda_records.module', Cadres::MODULES))
            ->first(['silisda_records.*', 'villages.name as village_name', 'districts.name as district_name', 'members.name as member_name', 'users.name as creator_name', 'v.name as verifier_name']) ?? abort(404);
    }
}

<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use App\Support\Audit;
use App\Support\Cards;
use App\Support\Members;
use App\Support\Pdf;
use App\Support\ReportEvidence;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Portal anggota: hanya data milik anggota yang sedang masuk. */
class PortalController extends Controller
{
    public function home(Request $r)
    {
        $v = $r->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d|after_or_equal:from']);
        $m = $this->member();

        return view('portal.home', ['m' => $m, 'nik' => Members::maskNik($m->nik), ...MemberController::history($m->id, $v['from'] ?? null, $v['to'] ?? null),
            'upcoming' => DB::table('silisda_attendance')->join('silisda_assignments', 'silisda_assignments.id', '=', 'assignment_id')->where('member_id', $m->id)->where('status', 'issued')->orderBy('duty_date')->get(['silisda_assignments.*', 'presence', 'checkin_at'])]);
    }

    public function form()
    {
        return view('portal.report', ['categories' => config('laporan.categories')]);
    }

    /** Dipakai formulir biasa dan sinkronisasi luring; client_uuid mencegah laporan ganda. */
    public function store(Request $r, ReportService $service)
    {
        $m = $this->member();
        $categories = config('laporan.categories');
        $r->validate(['category' => ['required', Rule::in(array_keys($categories))]]);
        $c = $categories[$r->input('category')];
        $optional = in_array($r->input('category'), ['gangguan', 'darurat'], true);
        $v = $r->validate(self::rules($optional) + ReportEvidence::rules(! $optional));
        $files = array_map(fn ($f) => ['path' => $f->getRealPath(), 'name' => $f->getClientOriginalName(), 'meta' => ['member_id' => $m->id, 'source' => 'portal']], $r->file('attachments', []));
        $result = $service->create($c['module'], self::payload($r->input('category'), $c, $v, $m, 'portal'), $files);

        return $r->expectsJson()
            ? response()->json($result, $result['created'] ? 201 : 200)
            : redirect()->route('portal.home')->with('ok', 'Laporan '.$result['report_no'].' diterima dan menunggu verifikasi.');
    }

    public static function rules(bool $optionalLocation): array
    {
        return ['client_uuid' => 'required|uuid', 'text' => 'required|string|min:10|max:1800', 'occurred_at' => 'required|date|before_or_equal:'.now()->addMinutes(10)->toDateTimeString().'|after:'.now()->subDays(30)->toDateTimeString(),
            'personnel' => 'required|integer|between:1,1000', 'lat' => ($optionalLocation ? 'nullable' : 'required').'|numeric|between:-90,90', 'lon' => ($optionalLocation ? 'nullable' : 'required').'|numeric|between:-180,180'];
    }

    public static function payload(string $key, array $c, array $v, object $member, string $source): array
    {
        $at = \Carbon\CarbonImmutable::parse($v['occurred_at']);
        $details = $c['details'] + [$c['text'] => $v['text']];
        if (isset($c['people'])) {
            $details[$c['people']] = (int) $v['personnel'];
        }

        return ['village_id' => $member->village_id, 'member_id' => $member->id, 'category' => $key, 'links' => $c['links'], 'title' => $c['name'].' — '.$at->format('d/m/Y H.i'),
            'record_date' => $at->toDateString(), 'occurred_at' => $at->toDateTimeString(), 'personnel' => (int) $v['personnel'], 'lat' => $v['lat'] ?? null, 'lon' => $v['lon'] ?? null,
            'loc_source' => isset($v['lat']) ? 'perangkat_anggota' : null, 'priority' => $c['priority'] ?? null, 'source' => $source, 'client_uuid' => $v['client_uuid'], 'details' => $details];
    }

    public function report(int $id)
    {
        $item = DB::table('silisda_records')->where('id', $id)->where('member_id', $this->member()->id)->first() ?? abort(404);

        return view('portal.show', ['item' => $item, 'text' => ReportService::narrative($item), 'attachments' => DB::table('silisda_documents')->where('record_id', $id)->count(),
            'followups' => DB::table('silisda_followups')->where('record_id', $id)->orderByDesc('id')->get(['status', 'note', 'created_at'])]);
    }

    public function card()
    {
        $id = DB::table('silisda_cards')->where('member_id', $this->member()->id)->where('status', 'aktif')->value('id') ?? abort(404, 'KTA belum diterbitkan.');
        Audit::log('printed', 'card', $id);

        return Pdf::response('pdf.cards', ['cards' => Cards::rows([$id])], 'kta-saya');
    }

    public function checkin(Request $r, int $assignment)
    {
        $m = $this->member();
        $v = $r->validate(['lat' => 'nullable|required_with:lon|numeric|between:-90,90', 'lon' => 'nullable|required_with:lat|numeric|between:-180,180']);
        DB::transaction(function () use ($assignment, $m, $v) {
            $a = DB::table('silisda_assignments')->where('id', $assignment)->where('status', 'issued')->lockForUpdate()->first() ?? abort(404);
            abort_unless(substr((string) $a->duty_date, 0, 10) === now()->toDateString(), 409, 'Absensi hanya dapat dilakukan pada tanggal tugas.');
            $n = DB::table('silisda_attendance')->where('assignment_id', $assignment)->where('member_id', $m->id)->whereNull('checkin_at')->update(['presence' => 'present', 'checkin_at' => now(), 'lat' => $v['lat'] ?? null, 'lon' => $v['lon'] ?? null, 'recorded_by' => auth()->id(), 'updated_at' => now()]);
            abort_unless($n, 409, 'Anda tidak terdaftar atau sudah mencatat kehadiran.');
            Audit::log('checkin', 'assignment', $assignment);
        });

        return back()->with('ok', 'Kehadiran tercatat.');
    }

    private function member(): object
    {
        return DB::table('members')->join('villages', 'villages.id', '=', 'members.village_id')->where('members.id', auth()->user()->member_id)->where('members.active', true)->first(['members.*', 'villages.name as village_name']) ?? abort(403, 'Keanggotaan tidak aktif.');
    }
}

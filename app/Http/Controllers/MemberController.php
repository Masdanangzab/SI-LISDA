<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Access;
use App\Support\Audit;
use App\Support\MemberImport;
use App\Support\Members;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class MemberController extends Controller
{
    public function show(int $id)
    {
        $m = $this->find($id);
        Audit::log('profile_viewed', 'member', $id);
        $full = auth()->user()->can('edit-members');

        return view('members.show', [
            'm' => $m, 'nik' => Members::maskNik($m->nik),
            'phone' => $m->phone ? ($full ? Crypt::decryptString($m->phone) : Phone::mask(Crypt::decryptString($m->phone))) : null,
            'address' => $full && $m->address ? Crypt::decryptString($m->address) : null, 'full' => $full,
            'account' => DB::table('users')->where('member_id', $id)->first(['id', 'email', 'active']),
            ...self::history($id),
        ]);
    }

    public static function history(int $id, ?string $from = null, ?string $to = null): array
    {
        return [
            'events' => DB::table('silisda_member_events')->where('member_id', $id)->orderByDesc('event_date')->get(),
            'cards' => DB::table('silisda_cards')->where('member_id', $id)->orderByDesc('id')->get(),
            'activities' => DB::table('silisda_records')->whereNull('archived_at')->where(fn ($q) => $q->where('member_id', $id)->orWhereIn('id', DB::table('silisda_participants')->where('member_id', $id)->select('record_id')))
                ->when($from, fn ($q) => $q->where('record_date', '>=', $from))->when($to, fn ($q) => $q->where('record_date', '<=', $to))->orderByDesc('record_date')->limit(50)->get(['id', 'report_no', 'title', 'module', 'record_date', 'verify_status']),
            'certificates' => DB::table('silisda_participants')->join('silisda_records', 'silisda_records.id', '=', 'record_id')->where('silisda_participants.member_id', $id)->where('module', 'kapasitas')->orderByDesc('record_date')->get(['title', 'record_date', 'presence', 'competency', 'certificate_no', 'valid_until']),
            'duties' => DB::table('silisda_attendance')->join('silisda_assignments', 'silisda_assignments.id', '=', 'assignment_id')->where('member_id', $id)->where('status', '<>', 'draft')->orderByDesc('duty_date')->limit(50)->get(['title', 'duty_date', 'presence', 'status']),
            'positions' => DB::table('silisda_positions')->where('member_id', $id)->orderByDesc('start_on')->get(),
        ];
    }

    public function photo(int $id)
    {
        $user = auth()->user();
        $q = $user->member_id ? DB::table('members')->where('id', $user->member_id) : Access::scoped('members');
        abort_unless($user->member_id || $user->can('view-members'), 403);
        $path = $q->where('members.id', $id)->value('photo_path');
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return response(Storage::disk('local')->get($path), 200, ['Content-Type' => 'image/jpeg']);
    }

    /** NIK lengkap hanya untuk administrator, dan setiap pembukaan tercatat. */
    public function revealNik(int $id)
    {
        $m = $this->find($id);
        Audit::log('nik_viewed', 'member', $id);

        return back()->with('reveal', 'NIK '.$m->name.': '.Crypt::decryptString($m->nik));
    }

    public function event(Request $r, int $id)
    {
        $this->find($id);
        $v = $r->validate(['kind' => ['required', Rule::in(array_keys(Members::EVENT_KINDS))], 'title' => 'required|string|max:200', 'event_date' => 'required|date_format:Y-m-d|before_or_equal:today', 'number' => 'nullable|string|max:150', 'note' => 'nullable|string|max:1000']);
        $key = Members::event($id, $v['kind'], $v['title'], $v['event_date'], $v['number'] ?? null, $v['note'] ?? null);
        Audit::log('event_added', 'member', $key);

        return back()->with('ok', 'Riwayat anggota ditambahkan.');
    }

    public function account(Request $r, int $id)
    {
        $m = $this->find($id);
        abort_unless($m->active, 409, 'Anggota tidak aktif.');
        $r->merge(['email' => strtolower((string) $r->input('email'))]);
        $v = $r->validate(['email' => 'required|email|max:191|unique:users,email', 'password' => 'required|string|min:10|max:72']);
        abort_if(DB::table('users')->where('member_id', $id)->exists(), 409, 'Anggota sudah memiliki akun.');
        $user = new User(['name' => $m->name, 'email' => $v['email'], 'password' => $v['password'], 'role' => 'anggota', 'active' => true]);
        $user->forceFill(['member_id' => $id, 'must_change_password' => true])->save();
        Audit::log('created', 'user', $user->id);

        return back()->with('ok', 'Akun portal anggota dibuat. Kata sandi wajib diganti saat pertama masuk.');
    }

    public function importForm()
    {
        return view('members.import', ['result' => session('import')]);
    }

    public function importTemplate()
    {
        return MemberImport::template();
    }

    public function import(Request $r)
    {
        $r->validate(['file' => 'required|file|mimes:xlsx|max:5120']);
        $result = MemberImport::run($r->file('file')->getRealPath(), $r->boolean('apply'));
        Audit::log($r->boolean('apply') ? 'imported' : 'import_checked', 'member');

        return redirect()->route('members.import')->with('import', $result);
    }

    private function find(int $id): object
    {
        return Access::scoped('members')->join('villages', 'villages.id', '=', 'members.village_id')->join('districts', 'districts.id', '=', 'villages.district_id')
            ->where('members.id', $id)->first(['members.*', 'villages.name as village_name', 'districts.name as district_name']) ?? abort(404);
    }
}

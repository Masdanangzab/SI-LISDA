<?php

namespace App\Http\Controllers;

use App\Support\Access;
use App\Support\Audit;
use App\Support\Members;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Anggota mengusulkan perubahan datanya sendiri; data induk baru berubah setelah disetujui operator wilayahnya. */
class ProfileRequestController extends Controller
{
    public const FIELDS = ['phone' => 'Nomor WhatsApp', 'address' => 'Alamat', 'education' => 'Pendidikan', 'occupation' => 'Pekerjaan'];

    public function form()
    {
        $m = $this->own();
        $last = DB::table('silisda_profile_requests')->where('member_id', $m->id)->orderByDesc('id')->first();

        return view('portal.profile', ['now' => self::current($m), 'last' => $last, 'asked' => $last && $last->status === 'menunggu' ? self::open($last) : []]);
    }

    public function store(Request $r)
    {
        $m = $this->own();
        $v = $r->validate(['phone' => 'nullable|string|max:40', 'address' => 'nullable|string|max:1000', 'education' => ['nullable', Rule::in(Members::EDUCATION)], 'occupation' => 'nullable|string|max:100']);
        $now = self::current($m);
        if (($v['phone'] ?? null) !== null) {
            $v['phone'] = Phone::normalize($v['phone']) ?? throw ValidationException::withMessages(['phone' => 'Nomor WhatsApp tidak dikenali.']);
        }
        // Kolom kosong berarti tidak diubah, sehingga data lama tidak terhapus tanpa sengaja.
        $change = array_filter($v, fn ($x, $k) => $x !== null && $x !== $now[$k], ARRAY_FILTER_USE_BOTH);
        if (! $change) {
            throw ValidationException::withMessages(['phone' => 'Belum ada data yang berubah.']);
        }
        DB::transaction(function () use ($m, $change) {
            DB::table('silisda_profile_requests')->where('member_id', $m->id)->where('status', 'menunggu')->delete();
            $id = DB::table('silisda_profile_requests')->insertGetId(['member_id' => $m->id, 'payload' => Crypt::encryptString(json_encode($change, JSON_THROW_ON_ERROR)), 'status' => 'menunggu', 'created_at' => now(), 'updated_at' => now()]);
            foreach (DB::table('users')->where('role', 'desa')->where('village_id', $m->village_id)->where('active', true)->pluck('id') as $u) {
                self::notify($u, 'Usulan perubahan data dari '.$m->name, 'anggota/usulan');
            }
            Audit::log('requested', 'member_profile', $id);
        });

        return redirect()->route('portal.profile')->with('ok', 'Usulan terkirim. Data berubah setelah disetujui operator desa.');
    }

    public function index()
    {
        $items = DB::table('silisda_profile_requests')->join('members', 'members.id', '=', 'member_id')->join('villages', 'villages.id', '=', 'members.village_id')->whereIn('members.village_id', Access::villageIds())
            ->where('status', 'menunggu')->orderBy('silisda_profile_requests.id')->paginate(30, ['silisda_profile_requests.*', 'members.name', 'members.phone', 'members.address', 'members.education', 'members.occupation', 'villages.name as village']);
        foreach ($items as $i) {
            [$i->asked, $i->now] = [self::open($i), self::current($i)];
        }

        return view('members.requests', ['items' => $items]);
    }

    public function decide(Request $r, int $id)
    {
        $v = $r->validate(['status' => 'required|in:disetujui,ditolak', 'note' => 'nullable|required_if:status,ditolak|string|max:300']);
        DB::transaction(function () use ($id, $v) {
            $q = DB::table('silisda_profile_requests')->where('id', $id)->lockForUpdate()->first() ?? abort(404);
            $m = Access::scoped('members')->where('members.id', $q->member_id)->first() ?? abort(404);
            abort_unless($q->status === 'menunggu', 409, 'Usulan sudah diperiksa.');
            if ($v['status'] === 'disetujui') {
                Members::save(self::open($q) + self::current($m) + ['village_id' => $m->village_id, 'active' => $m->active], $m);
            }
            // Isi usulan tidak disimpan lebih lama dari yang diperlukan.
            DB::table('silisda_profile_requests')->where('id', $id)->update(['status' => $v['status'], 'note' => $v['note'] ?? null, 'payload' => null, 'decided_by' => auth()->id(), 'decided_at' => now(), 'updated_at' => now()]);
            foreach (DB::table('users')->where('member_id', $m->id)->pluck('id') as $u) {
                self::notify($u, 'Usulan perubahan data Anda '.$v['status'].'.', 'portal/data-saya');
            }
            Audit::log('profile_'.$v['status'], 'member', $m->id);
        });

        return back()->with('ok', 'Usulan '.$v['status'].'.');
    }

    private static function current(object $m): array
    {
        return ['phone' => $m->phone ? Crypt::decryptString($m->phone) : null, 'address' => $m->address ? Crypt::decryptString($m->address) : null, 'education' => $m->education, 'occupation' => $m->occupation];
    }

    private static function open(object $q): array
    {
        return $q->payload ? array_intersect_key(json_decode(Crypt::decryptString($q->payload), true), self::FIELDS) : [];
    }

    private static function notify(int $user, string $title, string $link): void
    {
        DB::table('silisda_notifications')->insert(['user_id' => $user, 'level' => 'info', 'title' => mb_substr($title, 0, 200), 'link' => $link, 'created_at' => now()]);
    }

    private function own(): object
    {
        return DB::table('members')->where('id', auth()->user()->member_id)->where('active', true)->first() ?? abort(403, 'Keanggotaan tidak aktif.');
    }
}

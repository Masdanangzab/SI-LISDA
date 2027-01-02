<?php

namespace App\Http\Controllers;

use App\Support\Access;
use App\Support\Audit;
use App\Support\Cards;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CardController extends Controller
{
    public function index(Request $r)
    {
        $v = $r->validate(['village' => 'nullable|integer', 'filter' => 'nullable|in:belum,aktif,akan_habis,dicabut']);
        $scope = Access::scoped('members')->join('villages', 'villages.id', '=', 'members.village_id')
            ->leftJoin('silisda_cards', fn ($j) => $j->on('silisda_cards.member_id', '=', 'members.id')->whereRaw('silisda_cards.id = (select max(c.id) from silisda_cards c where c.member_id = members.id)'))
            ->when($v['village'] ?? null, fn ($q, $d) => $q->where('members.village_id', $d));
        match ($v['filter'] ?? null) {
            'belum' => $scope->whereNull('silisda_cards.id')->where('members.active', true),
            'aktif' => $scope->where('silisda_cards.status', 'aktif'),
            'akan_habis' => $scope->where('silisda_cards.status', 'aktif')->where('valid_until', '<=', now()->addDays(60)->toDateString()),
            'dicabut' => $scope->where('silisda_cards.status', 'dicabut'),
            default => null,
        };
        $items = $scope->orderBy('members.name')->orderBy('members.id')->paginate(50, ['members.id as member_id', 'members.name', 'members.active', 'members.photo_path', 'members.reg_no', 'villages.name as village_name', 'silisda_cards.id as card_id', 'card_no', 'valid_until', 'silisda_cards.status'])->withQueryString();

        return view('cards.index', ['items' => $items, 'villages' => Access::options()]);
    }

    public function issue(Request $r)
    {
        $v = $r->validate(['members' => 'required|array|min:1|max:100', 'members.*' => 'integer|distinct', 'valid_until' => 'required|date_format:Y-m-d|after:today|before:'.now()->addYears(10)->toDateString()]);
        $members = Access::scoped('members')->where('members.active', true)->whereIn('members.id', $v['members'])->pluck('members.id');
        abort_unless($members->count() === count($v['members']), 404);
        DB::transaction(function () use ($members, $v) {
            foreach ($members as $m) {
                DB::table('members')->where('id', $m)->lockForUpdate()->first();
                // Hanya satu kartu yang berlaku per anggota; kartu lama otomatis dicabut.
                DB::table('silisda_cards')->where('member_id', $m)->where('status', 'aktif')->update(['status' => 'dicabut', 'revoked_at' => now(), 'revoked_reason' => 'Diganti kartu baru', 'revoked_by' => auth()->id(), 'updated_at' => now()]);
                $name = 'card:'.now()->year;
                DB::table('silisda_sequences')->insertOrIgnore(['name' => $name, 'value' => 0]);
                $n = (int) DB::table('silisda_sequences')->where('name', $name)->lockForUpdate()->value('value') + 1;
                DB::table('silisda_sequences')->where('name', $name)->update(['value' => $n]);
                $id = DB::table('silisda_cards')->insertGetId(['member_id' => $m, 'card_no' => sprintf('KTA-%d-%05d', now()->year, $n), 'token' => (string) Str::uuid(), 'issued_on' => now()->toDateString(), 'valid_until' => $v['valid_until'], 'issued_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
                Audit::log('issued', 'card', $id);
            }
        });

        return back()->with('ok', $members->count().' e-KTA diterbitkan.');
    }

    public function revoke(Request $r, int $id)
    {
        $v = $r->validate(['reason' => 'required|string|min:5|max:300']);
        DB::transaction(function () use ($id, $v) {
            $card = DB::table('silisda_cards')->where('id', $id)->lockForUpdate()->first() ?? abort(404);
            abort_unless(Access::scoped('members')->where('members.id', $card->member_id)->exists(), 404);
            abort_unless($card->status === 'aktif', 409, 'Kartu sudah dicabut.');
            DB::table('silisda_cards')->where('id', $id)->update(['status' => 'dicabut', 'revoked_at' => now(), 'revoked_reason' => $v['reason'], 'revoked_by' => auth()->id(), 'updated_at' => now()]);
            Audit::log('revoked', 'card', $id);
        });

        return back()->with('ok', 'KTA dicabut. QR-nya langsung tidak berlaku.');
    }

    public function pdf(Request $r)
    {
        $v = $r->validate(['cards' => 'required|array|min:1|max:50', 'cards.*' => 'integer|distinct', 'format' => 'nullable|in:kartu,a4']);
        $ids = DB::table('silisda_cards')->whereIn('id', $v['cards'])->where('status', 'aktif')->whereIn('member_id', Access::scoped('members')->where('members.active', true)->select('members.id'))->pluck('id');
        abort_unless($ids->count() === count($v['cards']), 404);
        foreach ($ids as $id) {
            Audit::log('printed', 'card', $id);
        }

        return Cards::pdf($ids->all(), 'e-kta-satlinmas', $v['format'] ?? 'a4');
    }
}

<?php

namespace App\Support;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class Cards
{
    /** @return 'aktif'|'kedaluwarsa'|'dicabut'|'nonaktif'|'tidak_dikenal' */
    public static function status(string $token): string
    {
        $card = DB::table('silisda_cards')->join('members', 'members.id', '=', 'silisda_cards.member_id')
            ->where('token', $token)->first(['silisda_cards.status', 'valid_until', 'members.active']);
        if ($card) {
            return match (true) {
                $card->status !== 'aktif' => 'dicabut',
                ! $card->active => 'nonaktif',
                substr((string) $card->valid_until, 0, 10) < now()->toDateString() => 'kedaluwarsa',
                default => 'aktif',
            };
        }
        // Kartu draf RC22 memakai token pada data anggota; tidak berlaku lagi begitu kartu bernomor terbit.
        $member = DB::table('members')->where('card_token', $token)->first(['id', 'active']);
        if (! $member || DB::table('silisda_cards')->where('member_id', $member->id)->exists()) {
            return 'tidak_dikenal';
        }

        return $member->active ? 'aktif' : 'nonaktif';
    }

    public static function qr(string $url, int $size = 150): string
    {
        return (new Writer(new ImageRenderer(new RendererStyle($size, 1), new SvgImageBackEnd)))->writeString($url);
    }

    public static function rows(array $cardIds): array
    {
        return DB::table('silisda_cards')->join('members', 'members.id', '=', 'silisda_cards.member_id')
            ->join('villages', 'villages.id', '=', 'members.village_id')->join('districts', 'districts.id', '=', 'villages.district_id')
            ->whereIn('silisda_cards.id', $cardIds)->orderBy('members.name')
            ->get(['silisda_cards.*', 'members.name', 'members.position', 'members.reg_no', 'members.photo_path', 'villages.name as village', 'districts.name as district'])
            ->map(function ($c) {
                $c->qr = base64_encode(self::qr(route('card.verify', $c->token), 200));
                $c->photo = $c->photo_path && Storage::disk('local')->exists($c->photo_path) ? base64_encode(Storage::disk('local')->get($c->photo_path)) : null;

                return $c;
            })->all();
    }
}

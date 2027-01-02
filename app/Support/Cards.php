<?php

namespace App\Support;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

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

    public const PROVINCE = 'KALIMANTAN SELATAN';

    public const REGENCY = 'KAB. TANAH BUMBU';

    /** Data kartu untuk dicetak. NIK lengkap hanya ada pada berkas PDF, tidak pada QR maupun layar. */
    public static function rows(array $cardIds): array
    {
        return self::query()->join('silisda_cards', 'silisda_cards.member_id', '=', 'members.id')->whereIn('silisda_cards.id', $cardIds)
            ->orderBy('members.name')->orderBy('members.id')->get([...self::FIELDS, 'silisda_cards.token'])
            ->map(function ($m) {
                $photo = $m->photo_path && Storage::disk('local')->exists($m->photo_path) ? 'data:image/jpeg;base64,'.base64_encode(Storage::disk('local')->get($m->photo_path)) : null;

                return self::face($m, $m->token, Crypt::decryptString($m->nik), $photo);
            })->all();
    }

    /** Kartu untuk layar: NIK disamarkan. Tanpa kartu aktif hasilnya pratinjau. */
    public static function preview(int $member): object
    {
        $m = self::query()->where('members.id', $member)->first([...self::FIELDS, 'members.card_token']) ?? abort(404);
        $card = DB::table('silisda_cards')->where('member_id', $member)->where('status', 'aktif')->first(['id', 'token', 'valid_until']);
        $face = self::face($m, $card->token ?? $m->card_token, Members::maskNik($m->nik), $m->photo_path ? route('members.photo', $member) : null);
        $face->card = $card;

        return $face;
    }

    public static function pdf(array $cardIds, string $name, string $format = 'kartu'): Response
    {
        $assets = [];
        $src = function (string $file) use (&$assets) {
            return $assets[$file] ??= 'data:image/png;base64,'.base64_encode((string) file_get_contents(public_path('gambar-kta/'.$file)));
        };

        return Pdf::response('pdf.cards', ['cards' => self::rows($cardIds), 'format' => $format, 'src' => $src, 'css' => file_get_contents(public_path('kta.css'))], $name,
            $format === 'kartu' ? [0, 0, 85 * 72 / 25.4, 55 * 72 / 25.4] : 'A4', 'portrait', self::FONTS);
    }

    private const FONTS = [['kta', 'normal', 'archivo-500.ttf'], ['kta', 'bold', 'archivo-600.ttf'], ['kta-isi', 'normal', 'archivo-400.ttf']];

    private const FIELDS = ['members.name', 'members.nik', 'members.address', 'members.reg_no', 'members.photo_path', 'villages.name as village', 'villages.type', 'districts.name as district'];

    private static function query()
    {
        return DB::table('members')->join('villages', 'villages.id', '=', 'members.village_id')->join('districts', 'districts.id', '=', 'villages.district_id');
    }

    /** Susunan baris mengikuti contoh kartu dari Satpol PP dan Damkar Tanah Bumbu. */
    private static function face(object $m, string $token, #[\SensitiveParameter] string $nik, ?string $photo): object
    {
        $address = trim((string) preg_replace('/\s+/u', ' ', $m->address ? Crypt::decryptString($m->address) : ''));
        $lines = self::lines($address !== '' ? $address : ($m->type === 'kelurahan' ? 'Kel. ' : 'Desa ').$m->village.' Kec. '.$m->district);
        $name = Str::limit($m->name, 90, '…');
        $fit = fn (string $t, int $room) => round(max(1.1, min(2.1, 2.1 * $room / max(1, mb_strlen($t)))), 2);
        $rows = [[17.4, 21.3, 29.7, 'Nama', $name, $fit($name, 42)], [20.3, 21.3, 29.7, 'NIK', $nik, 2.1]];
        $y = 23.2;
        foreach ($lines as $i => $line) {
            $rows[] = [$y, 21.3, $i ? 30.6 : 29.7, $i ? '' : 'Alamat', $line, 2.1];
            $y += 2.9;
        }
        $y += .72;
        foreach (['Kel/Desa' => $m->village, 'Kecamatan' => $m->district, 'Kab/Kota' => self::REGENCY, 'Provinsi' => self::PROVINCE] as $label => $value) {
            $rows[] = [round($y, 2), 23.9, 35.8, $label, $value, $fit($value, 36)];
            $y += 2.9;
        }

        return (object) ['baris' => $rows, 'reg_no' => $m->reg_no ?? '-', 'foto' => $photo, 'qr' => 'data:image/svg+xml;base64,'.base64_encode(self::qr(route('card.verify', $token), 200))];
    }

    /** Paling banyak dua baris; alamat yang lebih panjang dipotong dengan tanda elipsis. */
    private static function lines(string $text): array
    {
        $all = explode("\n", wordwrap(Str::limit($text, 90, '…'), 46, "\n", true));

        return count($all) < 3 ? $all : [$all[0], mb_substr($all[1], 0, 45).'…'];
    }
}

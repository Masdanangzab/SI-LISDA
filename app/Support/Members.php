<?php

namespace App\Support;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Penyimpanan anggota untuk formulir dan impor Excel; NIK selalu terenkripsi dan unik lewat HMAC. */
final class Members
{
    public const EDUCATION = ['SD', 'SMP', 'SMA/SMK', 'D1-D3', 'S1/D4', 'S2', 'S3', 'Lainnya'];

    public const EVENT_KINDS = ['pengangkatan' => 'Pengangkatan', 'pendidikan' => 'Pendidikan', 'pelatihan' => 'Pelatihan', 'prestasi' => 'Prestasi', 'penempatan' => 'Penempatan', 'lainnya' => 'Lainnya'];

    public static function save(#[\SensitiveParameter] array $v, ?object $old = null, ?UploadedFile $photo = null): int
    {
        $nik = $v['nik'] ?? null;
        unset($v['nik']);
        $id = $old?->id;
        $phone = Phone::normalize($v['phone'] ?? null);
        $v['address'] = isset($v['address']) ? Crypt::encryptString($v['address']) : null;
        $v['phone'] = isset($v['phone']) ? Crypt::encryptString($phone ?? $v['phone']) : null;
        $v['phone_hash'] = $phone ? Phone::digest($phone) : null;
        $v['wa_registered_at'] = $phone ? ($old && $old->phone_hash === $v['phone_hash'] ? $old->wa_registered_at : now()) : null;
        if ($nik !== null) {
            $v['nik_hash'] = NikIndex::digest((string) $nik, NikIndex::configuredKey());
            $v['nik'] = Crypt::encryptString($nik);
        }
        self::ensureUnique($v, $id);

        $path = null;
        if ($photo) {
            $path = self::storePhoto($photo);
            $v['photo_path'] = $path;
        }
        try {
            $key = DB::transaction(function () use ($v, $id, $old) {
                if ($id) {
                    DB::table('members')->where('id', $id)->update($v + ['updated_at' => now()]);
                    if ((int) $old->village_id !== (int) $v['village_id']) {
                        // Regu berlaku per desa; anggota yang pindah harus ditempatkan ulang.
                        DB::table('silisda_team_members')->where('member_id', $id)->delete();
                        $name = DB::table('villages')->where('id', $v['village_id'])->value('name');
                        // Nomor registrasi memuat kode wilayah, jadi anggota pindah mendapat nomor baru dan kartu lamanya dicabut.
                        DB::table('members')->where('id', $id)->update(['reg_no' => self::nextRegNo((int) $v['village_id'])]);
                        DB::table('silisda_cards')->where('member_id', $id)->where('status', 'aktif')->update(['status' => 'dicabut', 'revoked_at' => now(), 'revoked_reason' => 'Pindah wilayah, nomor registrasi berubah', 'revoked_by' => auth()->id(), 'updated_at' => now()]);
                        self::event($id, 'penempatan', 'Pindah wilayah ke '.$name, now()->toDateString(), null, $old->reg_no ? 'Nomor registrasi sebelumnya: '.$old->reg_no : null);
                    }
                    if (! $v['active']) {
                        DB::table('users')->where('member_id', $id)->update(['active' => false]);
                        DB::table('silisda_wa_sessions')->where('member_id', $id)->delete();
                    }
                    Audit::log('updated', 'member', $id);

                    return $id;
                }
                $key = DB::table('members')->insertGetId($v + ['card_token' => (string) Str::uuid(), 'created_at' => now(), 'updated_at' => now()]);
                DB::table('members')->where('id', $key)->update(['reg_no' => self::nextRegNo((int) $v['village_id'])]);
                if (! empty($v['appointed_on'])) {
                    self::event($key, 'pengangkatan', 'Pengangkatan anggota Satlinmas', $v['appointed_on'], $v['sk_number'] ?? null);
                }
                Audit::log('created', 'member', $key);

                return $key;
            });
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            if ($e instanceof UniqueConstraintViolationException) {
                self::ensureUnique($v, $id);
            }
            // Jangan meneruskan galat basis data yang membawa nilai terikat (NIK terenkripsi, alamat).
            throw $e instanceof \Illuminate\Database\QueryException ? new \RuntimeException('Penyimpanan anggota gagal.') : $e;
        }
        if ($path && $old?->photo_path) {
            Storage::disk('local')->delete($old->photo_path);
        }

        return $key;
    }

    /**
     * Susunan Permendagri 11/2023: kode wilayah Kemendagri (provinsi.kabupaten.kecamatan.desa), tahun pendaftaran,
     * lalu nomor urut per desa/kelurahan yang terus berlanjut dan tidak dipakai ulang. Panggil di dalam transaksi.
     */
    public static function nextRegNo(int $village, ?int $year = null): string
    {
        $name = 'reg:'.$village;
        DB::table('silisda_sequences')->insertOrIgnore(['name' => $name, 'value' => 0]);
        $n = (int) DB::table('silisda_sequences')->where('name', $name)->lockForUpdate()->value('value') + 1;
        DB::table('silisda_sequences')->where('name', $name)->update(['value' => $n]);

        return sprintf('%s.%d.%04d', DB::table('villages')->where('id', $village)->value('code'), $year ?? now()->year, $n);
    }

    public static function event(int $member, string $kind, string $title, string $date, ?string $number = null, ?string $note = null): int
    {
        return DB::table('silisda_member_events')->insertGetId(['member_id' => $member, 'kind' => $kind, 'title' => $title, 'event_date' => $date, 'number' => $number, 'note' => $note, 'created_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
    }

    public static function maskNik(#[\SensitiveParameter] string $encrypted): string
    {
        return '••••••••••••'.substr(Crypt::decryptString($encrypted), -4);
    }

    private static function ensureUnique(array $v, ?int $id): void
    {
        foreach (['nik_hash' => ['nik', 'NIK sudah terdaftar. Gunakan data anggota yang ada atau hubungi administrator.'], 'phone_hash' => ['phone', 'Nomor WhatsApp sudah dipakai anggota lain.']] as $col => [$field, $msg]) {
            if (! empty($v[$col]) && DB::table('members')->where($col, $v[$col])->when($id, fn ($q) => $q->where('id', '<>', $id))->exists()) {
                throw ValidationException::withMessages([$field => $msg]);
            }
        }
    }

    /** Foto digambar ulang agar metadata EXIF (termasuk lokasi) dan muatan tersembunyi ikut hilang. */
    private static function storePhoto(UploadedFile $file): string
    {
        $ext = UploadGuard::extension($file->getRealPath());
        $img = in_array($ext, ['jpg', 'png'], true) ? @imagecreatefromstring((string) file_get_contents($file->getRealPath())) : false;
        if (! $img) {
            throw ValidationException::withMessages(['photo' => 'Foto tidak dapat dibaca. Gunakan JPG atau PNG.']);
        }
        [$w, $h] = [imagesx($img), imagesy($img)];
        $scale = max(300 / $w, 400 / $h);
        $out = imagecreatetruecolor(300, 400);
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
        imagecopyresampled($out, $img, 0, 0, (int) (($w - 300 / $scale) / 2), (int) (($h - 400 / $scale) / 2), 300, 400, (int) (300 / $scale), (int) (400 / $scale));
        ob_start();
        imagejpeg($out, null, 85);
        $path = 'member-photos/'.Str::uuid().'.jpg';
        Storage::disk('local')->put($path, (string) ob_get_clean());

        return $path;
    }
}

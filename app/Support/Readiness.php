<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Hal yang dapat diperiksa aplikasi sendiri sebelum dibuka untuk umum. Tidak menampilkan nilai rahasia. */
final class Readiness
{
    public const BEAT = 'silisda:cron';

    /** @return list<array{state:string,name:string,detail:string}> state: baik, perlu, wajib */
    public static function checks(Request $r): array
    {
        $out = [];
        $add = function (bool $ok, string $name, string $good, string $fix, string $bad = 'wajib') use (&$out) {
            $out[] = ['state' => $ok ? 'baik' : $bad, 'name' => $name, 'detail' => $ok ? $good : $fix];
        };
        $add(app()->isProduction(), 'Mode aplikasi', 'Mode produksi aktif.', 'Isi APP_ENV=production pada .env.');
        $add(! config('app.debug'), 'Rincian galat', 'Rincian galat tidak ditampilkan kepada pengunjung.', 'Isi APP_DEBUG=false. Bila aktif, pengunjung dapat melihat isi konfigurasi.');
        $add($r->isSecure() && str_starts_with((string) config('app.url'), 'https://'), 'HTTPS', 'Alamat memakai HTTPS.', 'Pasang sertifikat SSL di hosting dan isi APP_URL dengan alamat https://. Tanpa HTTPS, kata sandi dapat disadap serta lokasi dan mode luring tidak berfungsi.');
        $add(config('session.secure') === true, 'Cookie masuk', 'Cookie hanya dikirim lewat HTTPS.', 'Isi SESSION_SECURE_COOKIE=true.');
        $add(DB::getDriverName() !== 'sqlite', 'Basis data', 'Memakai MySQL atau MariaDB.', 'SQLite hanya untuk mencoba di satu komputer. Gunakan MySQL atau MariaDB di hosting.');
        $add((string) config('silisda.nik_index_key') !== '', 'Kunci pencarian NIK', 'Kunci terisi.', 'Isi SILISDA_NIK_INDEX_KEY sebelum data anggota dimasukkan, lalu simpan salinannya di tempat aman.');
        $demo = DB::table('users')->where('email', 'like', '%@contoh.test')->where('active', true)->count();
        $add($demo === 0, 'Akun contoh', 'Tidak ada akun contoh yang aktif.', $demo.' akun contoh masih aktif. Mulai dari basis data kosong, bukan dari data contoh.');
        $add(in_array('admin', config('silisda.mfa_roles'), true) && in_array('kabupaten', config('silisda.mfa_roles'), true), 'Verifikasi dua langkah', 'Wajib untuk admin dan kabupaten.', 'Isi SILISDA_MFA_ROLES=admin,kabupaten.');
        $add(DB::table('users')->where('role', 'admin')->where('active', true)->whereNotNull('totp_enabled_at')->exists(), 'Verifikasi dua langkah admin', 'Sudah diaktifkan.', 'Aktifkan pada halaman Akun saya.');
        $beat = Cache::get(self::BEAT);
        $add($beat !== null && now()->timestamp - (int) $beat < 600, 'Tugas terjadwal', 'Berjalan dalam 10 menit terakhir.', 'Pasang cron php artisan schedule:run setiap menit. Tanpa ini peringatan harian, pemulihan WhatsApp, dan penghapusan data kedaluwarsa tidak berjalan.');
        $free = @disk_free_space(storage_path());
        $add(is_writable(storage_path('app')) && is_writable(storage_path('logs')) && ($free === false || $free > 1_000_000_000), 'Ruang simpan', 'Folder dapat ditulis dan ruang kosong lebih dari 1 GB.', 'Periksa izin tulis folder storage dan sisa ruang hosting.');
        $add(self::bytes((string) ini_get('upload_max_filesize')) >= 16 << 20 && self::bytes((string) ini_get('post_max_size')) >= 32 << 20, 'Batas unggah', 'Foto dan video 16 MB dapat diunggah.', 'Atur upload_max_filesize=16M atau lebih dan post_max_size=32M atau lebih pada PHP. Sekarang '.ini_get('upload_max_filesize').' dan '.ini_get('post_max_size').'.', 'perlu');
        $villages = DB::table('villages')->where('active', true)->count();
        $with = DB::table('users')->where('role', 'desa')->where('active', true)->distinct()->count('village_id');
        $add($villages > 0 && $with >= $villages, 'Akun desa dan kelurahan', 'Semua wilayah memiliki operator.', $with.' dari '.$villages.' wilayah memiliki operator. Buat lewat Akun wilayah sekaligus.', 'perlu');
        $pos = DB::table('users')->where('role', 'posyandu')->where('active', true)->distinct()->count('village_id');
        $add($villages > 0 && $pos >= $villages, 'Akun Posyandu', 'Semua desa dan kelurahan memiliki akun Posyandu.', $pos.' dari '.$villages.' desa/kelurahan memiliki akun Posyandu. Buat lewat Akun wilayah sekaligus.', 'perlu');
        $add(DB::table('users')->where('role', 'verifikator')->where('active', true)->exists(), 'Verifikator', 'Tersedia.', 'Buat paling sedikit satu akun verifikator agar laporan petugas dapat diperiksa orang lain.', 'perlu');
        $add(DB::table('silisda_articles')->whereNotNull('published_at')->exists(), 'Materi edukasi', 'Sudah ada yang diterbitkan.', 'Periksa draf materi lalu terbitkan, agar halaman depan berisi.', 'perlu');
        $add((bool) config('ultimate.public_intake'), 'Aduan masyarakat', 'Dibuka. Pastikan ada petugas yang memeriksa antrean setiap hari.', 'Masih ditutup. Isi SILISDA_PUBLIC_INTAKE=true bila petugas dan tata cara penanganannya sudah siap.', 'perlu');

        return $out;
    }

    public static function beat(): void
    {
        Cache::forever(self::BEAT, now()->timestamp);
    }

    public static function bytes(string $v): int
    {
        $n = (int) $v;
        if ($n <= 0) {
            return PHP_INT_MAX;
        }

        return $n << match (strtolower(substr(trim($v), -1))) {
            'g' => 30, 'm' => 20, 'k' => 10, default => 0
        };
    }
}

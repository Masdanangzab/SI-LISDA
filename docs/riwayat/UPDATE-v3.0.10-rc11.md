# RC11 — 19 Desember 2026 — gerbang staging
Baseline RC10 ZIP diperiksa. Tidak ada perubahan kode bisnis, migrasi, master wilayah atau IPM. Laravel 13 dipertahankan (dukungan keamanan resmi sampai 17 Maret 2028: https://laravel.com/php/docs/13.x/releases).

## Artefak baru
- `overlay/ops/preflight.php`: pemeriksaan PHP 8.3–8.5, ekstensi dan Composer tanpa membaca .env atau menyambung database. PDO SQLite diperlukan untuk tes cepat, PDO MySQL untuk aplikasi.
- `overlay/ops/staging-tests.sh` dan `phpunit-staging.xml`: runner khusus instalasi baru yang dapat dibuang; menolak konfigurasi cache dan .env.testing; memeriksa konfigurasi SQLite in-memory sebelum audit dan PHPUnit. Tidak menjalankan migrasi MySQL atau deploy.
- `overlay/tests/check_preflight.php`: enam kasus sintetis.

## Penggunaan
Dari paket: `php overlay/ops/preflight.php`. Pasang ekstensi yang dilaporkan dan Composer 2. Jalankan installer pada direktori baru, bukan proyek yang ada. Setelah instalasi, tinjau composer.lock, pastikan tidak ada kredensial atau koneksi eksternal produksi, dan jalankan dari direktori aplikasi `SILISDA_DISPOSABLE_TEST=YES bash ops/staging-tests.sh`. Runner hanya untuk lingkungan terisolasi; flag bukan bukti isolasi. Simpan log hasil. SQLite tidak membuktikan kompatibilitas MySQL; lanjutkan migrasi dan pengujian pada database MySQL/MariaDB sintetis terpisah. Jangan jalankan terhadap data asli.

## Hasil dan batasan
Preflight aktual gagal karena Composer dan 11 ekstensi belum tersedia. Enam kasus logika lulus, 73 file PHP non-Blade lulus lint, 13 skrip mandiri exit 0, shell syntax dan parse XML lulus. Guard tanpa flag menolak eksekusi. Runner PHPUnit belum diuji end-to-end. Tidak ada PR karena repo yang tersedia Om-Linmas-Siaga belum terkonfirmasi sebagai SI-LISDA. Tidak ada deployment. U01–U12 RC10 tetap belum lulus secara operasional. Prioritas berikut: staging aktual, validasi wilayah/IPM, backup/restore, audit dependensi dan RBAC. Katalog PDF belum diperbarui.

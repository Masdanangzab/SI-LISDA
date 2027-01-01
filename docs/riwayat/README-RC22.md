> RC22 (30 Desember 2026): validasi host kanonik dan skenario HTTP sintetis; belum diuji runtime. Baca docs/UPDATE-v3.0.21-rc22.md.
> RC21 (29 Desember 2026): baseline Laravel 13.46 dan kebijakan proxy koneksi langsung; runtime belum diuji. Baca docs/UPDATE-v3.0.20-rc21.md.
> RC20 (28 Desember 2026): gerbang keamanan framework dan audit lock; runtime belum diuji. Baca docs/UPDATE-v3.0.19-rc20.md.
> RC19 (27 Desember 2026): workflow CI staging dan log per suite; belum dijalankan di GitHub. Baca docs/UPDATE-v3.0.18-rc19.md.
> RC18 (26 Desember 2026): probe overlap transaksi terobservasi; belum lulus runtime.
> RC17 (25 Desember 2026): probe MySQL/MariaDB dengan validasi kode error duplikat; belum lulus runtime.
> RC16 (24 Desember 2026): probe konkurensi MySQL sintetis; docs/UPDATE-v3.0.15-rc16.md. Belum lulus runtime.
> RC15 (23 Desember 2026): verifikasi migrasi NIK; docs/UPDATE-v3.0.14-rc15.md. Belum lulus runtime.
> RC13 (21 Desember 2026): tambahan skenario pengujian privasi anggota; lihat docs/UPDATE-v3.0.12-rc13.md. Belum lulus runtime.
# v3.0.11 RC12 — container pengujian terisolasi; belum siap produksi. Baca docs/UPDATE-v3.0.11-rc12.md.

# v3.0.10 RC11 — gerbang staging; belum siap produksi. Baca docs/UPDATE-v3.0.10-rc11.md.

# v3.0.9 RC10 — persiapan integrasi dan cleanup ekspor; belum siap produksi.

# v3.0.8 RC9 — baca docs/UPDATE-v3.0.8-rc9.md; belum siap produksi.

# v3.0.7 RC8 — baca docs/UPDATE-v3.0.7-rc8.md; belum siap produksi.

# v3.0.6 RC7 — backup offline: baca docs/UPDATE-v3.0.6-rc7.md; belum siap produksi.

# v3.0.5 RC6 — baca docs/UPDATE-v3.0.5-rc6.md; belum siap produksi.

# v3.0.4 RC5 — baca docs/UPDATE-v3.0.4-rc5.md; belum siap produksi.

# Pembaruan v3.0.3 RC4 — baca docs/UPDATE-v3.0.3-rc4.md; kandidat rilis belum siap produksi.

# Pembaruan v3.0.2 RC3 — baca docs/UPDATE-v3.0.2-rc3.md; status belum siap produksi.

# SI-LISDA Ultimate v3.0.1 RC2

Baseline terbaru. Baca `docs/UPDATE-v3.0.1-rc2.md` untuk persyaratan bukti dukung wajib, migrasi dan gerbang rilis. Instruksi versi ini mengesampingkan uraian status versi lama.

## Petunjuk instalasi fondasi (warisan v2.0.0)
**Baca [pembaruan dan gerbang rilis v3](docs/UPDATE-v3.0.0-rc1.md) sebelum instalasi. Versi pengembangan, bukan final produksi.**


**Baca [UPDATE-v1.3.0](docs/UPDATE-v1.3.0.md) dan [Master Plan Ultimate](docs/MASTER-PLAN-ULTIMATE.md).**

**WAJIB baca [UPDATE-v1.2.0](docs/UPDATE-v1.2.0.md).** Master 157 kode sudah disertakan; admin dapat mengoreksi tanpa mengganti ID. Ketentuan terbaru mengesampingkan panduan sebelumnya.
**Paket source code + installer untuk instalasi baru, kandidat pengujian (RC), bukan aplikasi produksi yang telah terpasang.**
Dikembangkan dari paket IPM v1.0.0 dan kebutuhan proyek SI-LISDA. Tidak ditemukan repository aplikasi utama. Oleh karena itu ini merupakan baseline Laravel baru, bukan pengubahan aplikasi yang sedang berjalan. Tidak ada data pribadi atau akun bawaan. `overlay/` berisi semua kode aplikasi. Framework dan dependensi diunduh oleh Composer pada mesin tujuan. Tidak ada vendor, composer.lock aktual, server atau data MySQL dalam arsip.

## 1. Instalasi lokal (Laragon/terminal Linux)
PHP 8.3–8.5 dengan ekstensi Laravel, PDO MySQL, XMLWriter, Composer 2, MySQL/MariaDB kompatibel Laravel 13, internet untuk Composer. Tidak membutuhkan npm karena tampilan Blade/CSS lokal. Pastikan database **kosong khusus pengujian** tersedia, misalnya `silisda_db`, dengan akun database terbatas. Jangan menggunakan database produksi.

Ekstrak paket ke direktori kerja, buka terminal di direktori paket, lalu:
```
php install.php si-lisda
cd si-lisda
```
Installer menolak folder yang sudah ada. Jika Composer gagal, periksa error dan gunakan nama direktori baru; tidak ada penghapusan otomatis. Installer membuat kerangka Laravel 13, menyalin kode, memasang BaconQrCode, mengatur .env lokal dan APP_KEY. Sunting `.env` dengan kredensial database aktual; jangan commit. Set APP_URL sesuai alamat lokal dan jangan menggunakan debug aktif saat data nyata. Lanjutkan:
```
php artisan migrate
php artisan db:seed --class=WilayahTanbuSeeder
php artisan db:seed --class=Ipm2026Seeder
php artisan silisda:admin
php artisan route:list
php artisan test
php artisan serve --host=127.0.0.1
```
Buka http://127.0.0.1:8000. Masuk dengan akun yang dibuat secara interaktif. `php artisan test` menggunakan konfigurasi database pengujian skeleton Laravel; periksa `phpunit.xml` dahulu, pastikan SQLite in-memory (PDO SQLite) atau database TEST terpisah. Jangan jalankan pada data nyata. Jika tes gagal, jangan deploy. Untuk menjalankan tes logika tanpa framework: `php overlay/tests/check_ipm2026.php` dan `php overlay/tests/check_scope.php` dari folder paket.

## 2. Langkah awal operator
1. Master 12 kecamatan dan 157 desa/kelurahan tersedia setelah seeder wilayah dijalankan. Admin dapat mengoreksi melalui menu Wilayah & akun → Edit, dengan alasan dan sumber koreksi.
2. Buat akun kabupaten, kecamatan, desa dan verifikator. Akun wilayah wajib tepat cakupannya. Verifikator baca data operasional dan memverifikasi IPM, tidak dapat mengubah data operasional. Admin/kabupaten dapat mengajukan IPM, bukan menyetujui sendiri.
3. Masukkan data anggota, kegiatan, Poskamling, dukungan Posyandu, kapasitas, sarpras, log kedaruratan, kebijakan dan anggaran; masing-masing berfungsi sebagai register dasar. KTA draf cetak browser dengan token QR yang hanya mengungkap status aktif; NIK dienkripsi dan tidak masuk QR. Desain/pengesahan kartu resmi belum tersedia.
4. Buka menu IPM Satlinmas 2026; isi seluruh indikator, bukti PDF/JPG/PNG maksimal 10 MB (jenis file adalah kebijakan internal), ajukan ke verifikator. Persetujuan internal bukan nilai resmi Kemendagri. Bukti perlu diperiksa manual; pencatatan modul lain tidak otomatis menjadi bukti sah.
5. Ekspor CSV untuk modul register dan IPM, GeoJSON untuk Poskamling. Cetak melalui browser. Kode Google Maps Hybrid sudah tersedia; API key dan GeoJSON resmi diperlukan. Excel XLSX, impor anggota, foto KTA, API eksternal dan integrasi 112 belum termasuk.

## 3. Keamanan dan produksi
Lihat `docs/RELEASE.md` dan `docs/IPM-UAT.md`. Pastikan web root hanya `public/`; HTTPS; `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, izin file minimal. Simpan APP_KEY secara aman beserta backup terenkripsi; jangan rotasi tanpa prosedur migrasi enkripsi dan hash NIK. Jangan symlink storage privat IPM ke public. Konfigurasikan batas unggah PHP/proxy >10 MB, pemindaian malware, kuota, retensi, MFA, pemulihan akun, peninjauan izin, log keamanan dan backup/restore. Semua masih wajib diverifikasi sebelum produksi. Untuk server produksi gunakan deployment terkelola, bukan `artisan serve`. QR pada localhost hanya bisa dibuka di mesin lokal; gunakan URL HTTPS resmi sesudah persetujuan.

## 4. Rujukan dan keputusan
Master IPM berdasarkan materi Subdit Perlindungan Masyarakat *Pemutakhiran dan Pengisian IPM Satlinmas* hlm. 18–19. Bobot Pemberdayaan 0,204 (hlm. 19) dipakai sementara, tidak sama dengan hlm. 16. Nilai resmi dinonaktifkan; simulasi kesiapan internal memakai normalisasi bobot. Target IKP 2026 77,5 bukan realisasi daerah. Dasar framework: https://laravel.com/docs/13.x/releases dan https://laravel.com/docs/13.x/deployment. Struktur arsitektur dipilih Blade/CSS untuk mengurangi dependensi, bukan panel Filament. Daftar fitur dan batasannya di `docs/RELEASE.md`.


## Ketentuan wajib v3.0.1 RC2
Setiap register operasional wajib memiliki lampiran privat foto/PDF (kecuali aduan awal/darurat awal; bukti wajib pada verifikasi/penutupan). Penutupan penugasan, pengajuan IKS dan pengukuran inovasi juga wajib evidence. Pertahankan akses wilayah, integritas dan audit. Baca docs/UPDATE-v3.0.1-rc2.md. Jangan menganggap bukti yang belum diperiksa sah.

## RC14 (22 Desember 2026)
Pemisahan kunci indeks NIK; lihat docs/UPDATE-v3.0.13-rc14.md sebelum upgrade. Belum lulus runtime/UAT.

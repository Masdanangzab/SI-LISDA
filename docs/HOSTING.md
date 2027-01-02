# Memindahkan SI-LISDA dari localhost ke hosting dan domain

Gunakan ZIP **hosting**, bukan folder yang dipakai di localhost. ZIP hosting sudah memuat `vendor`, jadi Composer tidak diperlukan di server.

Persetujuan Diskominfo dan syarat di [PRODUCTION_READINESS](PRODUCTION_READINESS.md) harus dipenuhi sebelum data anggota sungguhan dimasukkan.

## Yang harus tersedia di hosting

- PHP 8.3 sampai 8.5 dengan ekstensi `curl, dom, fileinfo, gd, intl, mbstring, openssl, pdo_mysql, pdo_sqlite, xml, zip`.
- MySQL 8.4, atau MariaDB 10.6, 10.11, atau 11.4. Versi lain belum diuji.
- Menu Terminal atau SSH, cron tiap menit (paling jarang tiap 6 menit), dan SSL untuk domain.

Hosting harus menjalankan PHP dan MySQL. Vercel, Netlify, dan GitHub Pages tidak dapat menjalankan SI-LISDA.

Ada dua cara memasang. Pilih salah satu: **ZIP** (langkah cPanel di bawah) atau **GitHub** (bagian berikutnya).

## Langkah (cPanel)

1. **Domain.** Arahkan DNS domain ke hosting. Atur *document root* domain ke `/home/NAMA/si-lisda/public`.
2. **SSL.** Aktifkan sertifikat (AutoSSL atau Let's Encrypt) dan pengalihan ke HTTPS. Login tidak berfungsi tanpa HTTPS.
3. **Unggah.** Unggah ZIP hosting ke folder rumah, bukan `public_html`, ekstrak, lalu ganti nama folder `SI-LISDA` menjadi `si-lisda`.
4. **Basis data.** Buat basis data dan pengguna baru melalui menu MySQL Databases, lalu beri pengguna itu semua hak pada basis data tersebut saja.
5. **Konfigurasi.** Di Terminal:
   ```bash
   cd ~/si-lisda
   cp env.production.example .env
   chmod 600 .env
   php artisan key:generate --force
   php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"
   ```
   Buka `.env`, isi `APP_URL=https://domain-anda`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, dan tempelkan hasil perintah terakhir ke `SILISDA_NIK_INDEX_KEY`.
   Simpan salinan `APP_KEY` dan `SILISDA_NIK_INDEX_KEY` di tempat aman. Tanpa keduanya, NIK tidak dapat dibaca lagi.
6. **Siapkan data.**
   ```bash
   php artisan migrate --seed --force
   php artisan silisda:admin
   php artisan optimize
   ```
7. **Cron tiap menit.**
   ```
   * * * * * cd ~/si-lisda && php artisan schedule:run >/dev/null 2>&1
   * * * * * cd ~/si-lisda && php artisan queue:work --stop-when-empty --max-time=50 >/dev/null 2>&1
   ```
   Bila penyedia membatasi cron paling cepat tiap 6 menit, misalnya hosting DomaiNesia, ganti `* * * * *` menjadi `*/6 * * * *` pada kedua baris. Semua tugas harian tetap berjalan. Hanya balasan WhatsApp yang dapat tertunda sampai 6 menit, jadi pakai VPS bila WhatsApp akan diaktifkan.
8. **Batas unggah.** Di MultiPHP INI Editor: `upload_max_filesize=16M`, `post_max_size=85M`, `max_file_uploads=20`, `memory_limit=256M`.

Setelah mengubah `.env`, jalankan lagi `php artisan optimize`.

## Hosting yang terhubung ke GitHub

GitHub sengaja tidak menyimpan `vendor` dan `.env`. Jadi setelah kode tersalin ke server, aplikasi **belum** dapat dibuka sebelum langkah ini dijalankan. Server memerlukan Git, Composer, dan Terminal atau SSH. Tanpa Composer, pakai cara ZIP.

1. **Cabang.** Pilih cabang yang berisi aplikasi. Sebelum rilis disetujui, kode lengkap ada di `develop`. Cabang `main` baru berisi README, dan baru diisi setelah ada persetujuan rilis.
2. **Folder.** Salin repository ke folder rumah, misalnya `~/si-lisda`, lalu arahkan *document root* domain ke `~/si-lisda/public`. Bila penyedia hanya mengizinkan `public_html`, berkas `.htaccess` di akar proyek mengalihkan semua permintaan ke `public/` (Apache atau LiteSpeed).
3. **Basis data dan SSL.** Ikuti langkah 2 dan 4 cara cPanel.
4. **Pasang.** Di Terminal:
   ```bash
   cd ~/si-lisda
   bash ops/pasang.sh      # membuat .env beserta kuncinya
   nano .env               # isi APP_URL, DB_DATABASE, DB_USERNAME, DB_PASSWORD
   bash ops/pasang.sh      # memasang vendor, tabel, dan data wilayah
   php artisan silisda:admin
   ```
   Bila `php` di server masih versi lama, tulis jalurnya: `PHP=/usr/local/bin/ea-php83 bash ops/pasang.sh`.
5. **Cron dan batas unggah.** Ikuti langkah 7 dan 8 cara cPanel.

Matikan pemasangan otomatis tiap ada perubahan di GitHub (*auto deploy*). Kode baru tanpa langkah pembaruan dapat membuat aplikasi galat. Simpan salinan `.env` di luar server; berkas ini tidak pernah masuk GitHub.

## Memperbarui versi

1. Cadangkan basis data dan folder `storage/app` (lihat *Cadangan di hosting bersama*).
2. Cara GitHub: ambil kode terbaru, lalu `bash ops/pasang.sh --sudah-dicadangkan`.
   Cara ZIP: timpa berkas lama dengan isi ZIP baru tanpa menghapus `.env` dan `storage`, lalu jalankan `php artisan optimize:clear --except=cache`, `php artisan migrate --force`, dan `php artisan optimize`.

## Cadangan di hosting bersama

`ops/backup.py` memerlukan GPG, Python, dan akses `mysqldump`. Bila hosting tidak menyediakannya, ekspor basis data lewat phpMyAdmin (format SQL) dan unduh folder `storage/app` lewat File Manager. Lakukan keduanya saat `php artisan down` aktif, lalu `php artisan up`. Simpan di tempat terkunci dan terpisah dari salinan `.env`.

## Periksa sebelum dipakai

- `https://domain-anda/up` menjawab 200.
- `https://domain-anda/.env` dan `https://domain-anda/database/` menjawab 404, atau 403.
- Admin dapat masuk. Administrator, kabupaten, dan verifikator diminta mengaktifkan verifikasi dua langkah.
- Satu laporan uji dengan foto dapat dikirim, diperiksa dari akun lain, lalu muncul di dashboard.

Bila muncul "Alamat tidak dikenali", nilai `APP_URL` tidak sama dengan alamat yang dibuka, termasuk bagian `www`.

## Hari peluncuran

1. Masuk sebagai admin, aktifkan verifikasi dua langkah, lalu buka *Pengaturan aplikasi > Kesiapan peluncuran*. Selesaikan semua yang bertanda **Wajib**.
2. Buat paling sedikit satu akun kabupaten dan satu verifikator di *Wilayah dan akun*.
3. Buat akun kecamatan, desa, dan Posyandu di *Akun wilayah sekaligus*, lalu bagikan satu per satu.
4. Periksa dan terbitkan materi di *Penertiban dan edukasi > Edukasi warga* agar halaman depan berisi.
5. Coba satu laporan dari ponsel operator desa sampai diverifikasi orang lain.
6. Buat cadangan pertama menurut [BACKUP_RESTORE](BACKUP_RESTORE.md).
7. Buka aduan masyarakat (`SILISDA_PUBLIC_INTAKE=true`, lalu `php artisan optimize`) hanya bila petugas antreannya sudah ditunjuk.

## Data dari localhost

Data contoh tidak dipindahkan. Mulailah dengan basis data kosong di server, lalu masukkan anggota melalui **Anggota > Impor** memakai templat Excel. Jangan menyalin `.env` atau `database.sqlite` dari localhost ke server.

## Status pengujian

Langkah ini diuji pada Apache 2.4 dengan PHP 8.3 dan MySQL 8.4 di kontainer. Penyedia hosting, domain, dan SSL yang sebenarnya **belum diuji**.

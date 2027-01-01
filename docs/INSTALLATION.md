# Instalasi

## Kebutuhan

| Komponen | Versi |
|---|---|
| PHP | 8.3 sampai 8.5 dengan ekstensi ctype, curl, dom, fileinfo, gd, intl, mbstring, openssl, pdo_mysql, pdo_sqlite, xml, xmlreader, zip |
| Basis data | MySQL 8.4 atau MariaDB 11.4 (keduanya diuji) |
| Composer | 2.x |
| Web server | Nginx atau Apache dengan HTTPS |
| Proses latar | `queue:work` dan cron tiap menit |

Node.js tidak diperlukan. Periksa server dengan `php ops/preflight.php`.

## Langkah yang sama di semua server

1. Salin kode dan jalankan `composer install --no-dev --optimize-autoloader`.
2. Buat basis data `utf8mb4` dan akun khusus aplikasi:
   ```sql
   CREATE DATABASE silisda CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'silisda'@'localhost' IDENTIFIED BY '<kata sandi kuat>';
   GRANT ALL PRIVILEGES ON silisda.* TO 'silisda'@'localhost';
   ```
3. `cp .env.example .env`, lalu isi `APP_URL`, `DB_*`, dan `SILISDA_NIK_INDEX_KEY`. Buat kunci indeks dengan
   `php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"`
4. `php artisan key:generate`. Simpan salinan `APP_KEY` dan `SILISDA_NIK_INDEX_KEY` di tempat aman. Tanpa keduanya, NIK tidak dapat dibaca atau dicocokkan lagi.
5. `php artisan migrate --seed --force` memuat 12 kecamatan, 157 desa/kelurahan, dan instrumen IPM 2026. Cocokkan kode wilayah dengan referensi resmi terbaru sebelum dipakai.
6. `php artisan silisda:admin` membuat akun administrator pertama.
7. Arahkan web server ke folder **`public/`**, bukan ke akar proyek.

Untuk produksi, atur juga `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, dan `SILISDA_MFA_ROLES=admin,kabupaten,verifikator`, lalu jalankan `php artisan optimize`.

## Windows (komputer pengembang)

1. Pasang PHP 8.3+, Composer, dan MySQL 8.4 atau MariaDB 11.4. Laragon menyediakan paketnya.
2. Aktifkan ekstensi di `php.ini`: `curl, fileinfo, gd, intl, mbstring, openssl, pdo_mysql, pdo_sqlite, zip`.
3. Di PowerShell, pada folder proyek:
   ```powershell
   composer install
   copy .env.example .env
   php artisan key:generate
   php artisan migrate --seed
   php artisan serve
   ```
4. Buka jendela kedua untuk `php artisan queue:work` dan jendela ketiga untuk `php artisan schedule:work`.

Langkah Windows **belum diuji** pada komputer Windows sungguhan.

## Linux atau VPS (Ubuntu)

```bash
sudo apt install nginx php8.3-fpm php8.3-{cli,curl,gd,intl,mbstring,mysql,sqlite3,xml,zip} mysql-server unzip
sudo mkdir -p /var/www/si-lisda      # salin kode ke sini, lalu langkah 1 sampai 6
sudo chown -R root:www-data /var/www/si-lisda
sudo chown -R www-data:www-data /var/www/si-lisda/storage /var/www/si-lisda/bootstrap/cache
sudo chmod 640 /var/www/si-lisda/.env
```

Periksa versi MySQL dari paket distribusi; versi yang diuji adalah 8.4.

Nginx:

```nginx
server {
    listen 443 ssl http2;
    server_name silisda.contoh.go.id;
    root /var/www/si-lisda/public;
    index index.php;
    client_max_body_size 85m;
    location / { try_files $uri $uri/ /index.php?$query_string; }
    location = /index.php {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
    }
    location ~ \.php$ { deny all; }
    location ~ /\.(?!well-known) { deny all; }
}
```

`php.ini`: `upload_max_filesize=16M`, `post_max_size=85M`, `max_file_uploads=20`, `memory_limit=256M`.

Pekerja antrean, `/etc/systemd/system/silisda-queue.service`:

```ini
[Unit]
Description=Antrean SI-LISDA
After=network.target mysql.service
[Service]
User=www-data
WorkingDirectory=/var/www/si-lisda
ExecStart=/usr/bin/php artisan queue:work --tries=5 --max-time=3600
Restart=always
[Install]
WantedBy=multi-user.target
```

Penjadwal, `sudo crontab -u www-data -e`:

```
* * * * * cd /var/www/si-lisda && php artisan schedule:run >> /dev/null 2>&1
```

## Hosting bersama (cPanel)

Hanya gunakan hosting yang menyediakan PHP 8.3+, SSH, cron, dan pengaturan document root.

1. Simpan proyek di luar `public_html`, misalnya `~/si-lisda`, lalu arahkan document root domain ke `~/si-lisda/public`.
2. Jalankan langkah 1 sampai 6 melalui SSH.
3. Tambahkan cron tiap menit: `php ~/si-lisda/artisan schedule:run`.
4. Karena proses permanen biasanya dilarang, tambahkan cron tiap menit kedua: `php ~/si-lisda/artisan queue:work --stop-when-empty --max-time=50`.

Jangan memindahkan isi proyek ke `public_html`; bukti dan `.env` dapat terbuka untuk umum. Untuk data pribadi anggota, server yang dikelola Diskominfo lebih sesuai daripada hosting bersama. Langkah ini **belum diuji** pada penyedia hosting tertentu.

## Pemeriksaan setelah instalasi

- `https://<alamat>/up` menjawab 200.
- `https://<alamat>/.env` dan `/storage/` menjawab 403 atau 404.
- Login berhasil dan `php artisan schedule:list` menampilkan jadwal.
- Unggah satu laporan uji dengan foto, periksa dari akun lain, lalu lihat di dashboard.

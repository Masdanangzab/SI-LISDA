# Deployment

Untuk hosting cPanel, hosting yang terhubung ke GitHub, dan domain sendiri, ikuti [HOSTING](HOSTING.md).

Tidak ada deployment otomatis. Setiap rilis ke produksi memerlukan persetujuan tertulis pemilik proses dan Diskominfo.

## Alur

`feature/*` ke `develop`, lalu `staging` untuk UAT, lalu `release/*` ke `main` setelah disetujui.

## Staging

1. Ikuti [INSTALLATION](INSTALLATION.md) pada server terpisah dengan basis data dan kunci sendiri.
2. Muat data sintetis: `php artisan db:seed --class=DemoSeeder`. Perintah ini menolak lingkungan `production` dan basis data yang sudah berisi.
3. Jalankan [UAT_CHECKLIST](UAT_CHECKLIST.md).

## Produksi

Sebelum:

- [ ] Semua syarat di [PRODUCTION_READINESS](PRODUCTION_READINESS.md) terpenuhi dan disetujui.
- [ ] Versi sudah ditandai dan CI lulus.
- [ ] Cadangan terbaru sudah diperiksa, lihat [BACKUP_RESTORE](BACKUP_RESTORE.md).
- [ ] Jadwal dan penanggung jawab rollback ditetapkan.

Pelaksanaan dengan folder rilis:

```bash
cd /var/www/rilis/3.0.0                # kode versi baru
composer install --no-dev --optimize-autoloader
ln -s /var/www/bersama/.env .env
rm -rf storage && ln -s /var/www/bersama/storage storage

(cd /var/www/si-lisda && php artisan down)
systemctl stop silisda-queue
# cadangkan basis data dan berkas di sini
php artisan migrate --force
php artisan optimize
ln -sfn /var/www/rilis/3.0.0 /var/www/si-lisda
systemctl reload php8.3-fpm
systemctl start silisda-queue
php artisan up
```

Sesudah:

- [ ] `/up` menjawab 200, login dan MFA berjalan.
- [ ] Satu laporan uji dibuat, diverifikasi, tampil di rekap, lalu diarsipkan.
- [ ] `php artisan schedule:list` dan status antrean normal.
- [ ] `storage/logs` tidak memuat galat baru selama satu jam.

## Memindahkan data RC22

Migrasi versi ini menambah kolom dan tabel pada skema RC22. Jumlah baris, rincian laporan, NIK, dan hubungan bukti diuji tetap utuh dengan data sintetis (`UpgradeFromRc22Test`). Data sungguhan tetap dicoba dahulu pada salinan. Laporan lama selain aduan terverifikasi masuk dengan status *menunggu* karena RC22 tidak mengenal verifikasi. Nomor telepon yang sah langsung dikenali WhatsApp; nomor ganda atau tidak sah perlu diperbaiki di formulir anggota. Bila NIK lama memakai indeks lama, migrasi berhenti dan meminta prosedur persetujuan di `docs/riwayat/UPDATE-v3.0.8-rc9.md` dan `ops/check-nik-integrity.php`.

# Rollback

## Kapan

Login gagal untuk banyak pengguna, data tampil di luar wilayahnya, laporan hilang atau ganda, atau galat 500 yang tidak dapat diperbaiki dalam 30 menit.

## Kode saja

Dipakai bila rilis tidak membawa migrasi baru.

```bash
php artisan down
systemctl stop silisda-queue
ln -sfn /var/www/rilis/<versi-lama> /var/www/si-lisda
cd /var/www/si-lisda && php artisan optimize
systemctl reload php8.3-fpm
systemctl start silisda-queue
php artisan up
```

## Kode dan basis data

Jangan memakai `migrate:rollback` untuk kembali ke RC22. Migrasi v3 mengubah bentuk data, sehingga cara yang aman adalah memulihkan cadangan.

1. `php artisan down` dan hentikan antrean serta cron.
2. Cadangkan keadaan sekarang. Laporan yang masuk setelah rilis hanya ada di sini.
3. Arahkan tautan ke versi lama.
4. Kosongkan basis data, lalu pulihkan cadangan sebelum rilis menurut [BACKUP_RESTORE](BACKUP_RESTORE.md).
5. Jalankan pemeriksaan selesai pada dokumen itu, lalu `php artisan up`.
6. Catat laporan yang perlu dimasukkan ulang dari cadangan langkah 2.

## Mematikan satu fitur

| Fitur | Cara |
|---|---|
| WhatsApp | `WHATSAPP_ENABLED=false` |
| Aduan publik | `SILISDA_PUBLIC_INTAKE=false` |
| AI | `SILISDA_AI_ENABLED=false` |
| Token API | Cabut di *Pengaturan aplikasi > Token API* |

Jalankan `php artisan config:cache` setelah mengubah `.env`.

Prosedur pemulihan data sudah diuji. Pergantian folder rilis di server sungguhan **BELUM DIUJI**.

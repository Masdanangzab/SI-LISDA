# SI-LISDA

Sistem Informasi Linmas Satu Data, Satpol PP dan Damkar Kabupaten Tanah Bumbu.

Tanah Bumbu BerAKSI. Dev App - Masdan.

Versi **3.0.0-rc.25**. Status: **Release Candidate (Staging Ready)**, belum untuk produksi. Syarat yang tersisa ada di [PRODUCTION_READINESS](docs/PRODUCTION_READINESS.md).

Laporan dari web, portal anggota, WhatsApp, API, dan aduan masyarakat masuk ke satu tabel yang sama, diperiksa petugas berwenang, lalu dihitung di dashboard, peta, dan rekap. Angka capaian hanya memakai laporan terverifikasi.

## Mulai cepat (komputer pengembang)

Perlu PHP 8.3 atau lebih baru, Composer 2, dan MySQL 8.4 atau MariaDB 11.4.

```bash
composer install
cp .env.example .env            # isi DB_* dan SILISDA_NIK_INDEX_KEY
php artisan key:generate
php artisan migrate --seed      # master wilayah dan instrumen IPM
php artisan db:seed --class=DemoSeeder   # opsional, data contoh sintetis
php artisan serve
```

Buka http://localhost:8000. Untuk instalasi tanpa data contoh, buat akun pertama dengan `php artisan silisda:admin`. Panduan lengkap Windows, Linux, hosting, dan VPS: [INSTALLATION](docs/INSTALLATION.md).

## Dokumentasi

| Untuk | Dokumen |
|---|---|
| Pengguna | [Panduan pengguna](docs/USER_GUIDE.md), [Panduan administrator](docs/ADMINISTRATOR_GUIDE.md) |
| Server | [Instalasi](docs/INSTALLATION.md), [Deployment](docs/DEPLOYMENT_GUIDE.md), [Rollback](docs/ROLLBACK_GUIDE.md), [Cadangan dan pemulihan](docs/BACKUP_RESTORE.md) |
| Pengembang | [Arsitektur](docs/ARCHITECTURE.md), [Skema basis data](docs/DATABASE_SCHEMA.md), [API](docs/API_DOCUMENTATION.md), [WhatsApp](docs/WHATSAPP_INTEGRATION.md), [Peta](docs/GIS_CONFIGURATION.md) |
| Penilaian | [Matriks kesenjangan](docs/GAP_MATRIX.md), [Laporan pengujian](docs/TEST_REPORT.md), [Kebijakan keamanan](docs/SECURITY_POLICY.md), [Kesiapan produksi](docs/PRODUCTION_READINESS.md), [Checklist UAT](docs/UAT_CHECKLIST.md), [Catatan perubahan](docs/CHANGELOG.md) |

Dokumen versi RC22 dan sebelumnya disimpan di `docs/riwayat/`.

## Batasan yang perlu diketahui

- Bukan pengganti layanan darurat. Register 112 hanya catatan internal dan tidak tersambung ke Call Center 112.
- Indeks Keaktifan adalah alat pembinaan internal, bukan skor IPM Kemendagri.
- WhatsApp, citra satelit, dan AI mati sampai kredensial resmi diisi.
- Batas desa resmi belum tersedia di repository.

## Aturan repository

Jangan memasukkan `.env`, kunci, token, atau data anggota. Gunakan data sintetis. Cabang: `main`, `develop`, `staging`, `feature/*`, `fix/*`, `release/*`. Perubahan masuk lewat pull request dengan CI lulus. CI tidak melakukan deployment.

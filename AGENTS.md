# Aturan pengembangan SI-LISDA

Baca `docs/ARCHITECTURE.md` dahulu. Aturan versi lama ada di `docs/riwayat/`.

- Laporan hanya dibuat, diubah, dan diverifikasi melalui `App\Services\ReportService`. Jangan menulis ke `silisda_records` dari tempat lain.
- Semua kueri berwilayah memakai `App\Support\Access`. Kewenangan baru ditambahkan di `App\Support\Scope` dan diuji untuk akses langsung, unduhan, dan ekspor.
- Angka resmi hanya memakai laporan terverifikasi. Pembuat tidak boleh memverifikasi pekerjaannya sendiri.
- NIK, alamat, dan nomor HP selalu terenkripsi. Jangan tampilkan di QR, log, ekspor, API, atau kirim ke AI.
- Jangan mengarang kode wilayah, koordinat, batas, formula IPM, logo, atau integrasi 112/SIM LINMAS.
- WhatsApp, AI, dan aduan publik mati secara bawaan.
- Service worker hanya menyimpan berkas statis.
- Jangan commit `.env`, kunci, token, atau data anggota. Pakai data sintetis.
- Jalankan `vendor/bin/phpunit` pada SQLite, MySQL, dan MariaDB. Setelah migrasi baru, perbarui `docs/DATABASE_SCHEMA.md` dengan `ops/schema-doc.py`.
- Gunakan branch dan pull request. Jangan deploy atau merge ke produksi tanpa persetujuan tertulis.
- Tulis hasil uji apa adanya; yang belum diuji ditandai BELUM DIUJI.

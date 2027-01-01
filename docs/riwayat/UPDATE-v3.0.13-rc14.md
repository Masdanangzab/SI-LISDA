# RC14 — pemisahan kunci indeks NIK (22 Desember 2026)
Baseline: arsip RC13. Laravel 13/PHP 8.4 dipertahankan. Tidak ada perubahan wilayah/IPM.

## Instalasi baru
Installer menghasilkan SILISDA_NIK_INDEX_KEY acak 32 byte, terpisah dari APP_KEY. Jangan menyalin rahasia ke Git, log atau tiket. Jalankan migrasi pada database kosong. Simpan kedua kunci dalam penyimpanan rahasia terpisah dari backup data. Fingerprint database menolak perubahan kunci indeks yang tidak direncanakan. Indeks unik members.nik_hash tetap berlaku global.

## Upgrade (belum diuji runtime; hanya staging sintetis dahulu)
1. Buat backup database dan dokumen terenkripsi serta backup kunci, buktikan restore. Pastikan tabel members dan audit menggunakan InnoDB pada MySQL/MariaDB. Periksa tidak ada duplikasi NIK historis dan seluruh ciphertext dapat didekripsi, tanpa mengekspor NIK ke log.
2. Hentikan seluruh writer: web, worker, scheduler, API, impor, akses SQL lain; aktifkan maintenance. Jangan hanya mengandalkan artisan down. Jangan jalankan installer baru di instalasi lama.
3. Review diff RC13–RC14, pasang file perubahan di staging, buat kunci indeks acak 32 byte dalam format base64: melalui secret manager. Pertahankan APP_KEY dan kunci lama yang diperlukan. Clear/rebuild config cache sesuai prosedur. Matikan debug dan query logging/monitoring yang menyimpan bindings.
4. Setelah persetujuan, jalankan migrasi dengan environment SILISDA_NIK_MIGRATION_APPROVED=YES. Migrasi rehash dalam transaksi, mempertahankan unique constraint, mencatat audit tanpa NIK. DDL MySQL dapat meninggalkan tabel state kosong jika gagal; jangan menghapus state atau mengganti kunci untuk memaksa kelulusan. Jangan jalankan migrasi paralel. Untuk data besar, ukur durasi dan kapasitas transaksi terlebih dahulu.
5. Uji jumlah anggota, decrypt, duplikasi lintas wilayah dan konkurensi, QR, fingerprint salah, kegagalan decrypt/duplikasi historis, audit, serta rollback melalui restore. Jangan membuka layanan sebelum lulus. Jika gagal, pertahankan maintenance, pulihkan backup beserta kode/kunci yang cocok. Migrasi down sengaja ditolak. Rotasi kunci indeks tersendiri belum didukung; perlu migrasi khusus.
6. Rotasi APP_KEY terpisah: Laravel mendukung APP_PREVIOUS_KEYS untuk dekripsi; re-enkripsi seluruh kolom terkait sebelum menghapus kunci lama. Uji cookie, signed URL, dan backup. Referensi https://laravel.com/php/docs/13.x/encryption (diperiksa 22 Desember 2026).

## Batasan
Belum ada pengujian migrasi Laravel, MySQL, konkurensi, atau restore aktual. Pengujian mandiri hanya membuktikan fungsi kriptografis dasar. Tidak ada perubahan data asli. Repository Om-Linmas-Siaga belum terkonfirmasi sebagai proyek ini. Tidak ada commit/push/PR/deploy.

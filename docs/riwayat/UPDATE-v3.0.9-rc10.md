# RC10 — 18 Desember 2026 — persiapan integrasi
Baseline RC9 ZIP. Tambahan ExportCleanup, command CleanupSilisdaExports, tes mandiri. Tidak mengubah database atau indikator.

## Operasi
`php artisan silisda:cleanup-exports` hanya menghitung kandidat. Retensi minimum 24 jam berdasarkan mtime. Untuk penghapusan, administrator teknis harus menjalankan `php artisan down`, menghentikan seluruh worker, scheduler dan request aktif (termasuk request yang melewati maintenance), memastikan direktori privat tidak ditulis proses lain, lalu `php artisan silisda:cleanup-exports --apply --workers-stopped`. Setelah pemeriksaan, pulihkan layanan sesuai SOP. Flag bukan deteksi worker aktual. Jangan menjadwalkan mode apply pada sistem aktif. Tidak menghapus symlink, hardlink, subfolder atau nama lain. Tidak mencatat nama file. Perlindungan mengasumsikan direktori dan parent terpercaya; bukan mitigasi terhadap proses lokal jahat yang menulis bersamaan.

## Gerbang staging/UAT (belum dijalankan)
Gunakan database kosong dan data sintetis, PHP 8.4, Composer 2, MySQL/MariaDB kompatibel. Jalankan installer pada folder baru; simpan composer.lock, composer audit, php artisan migrate, seed wilayah/IPM hanya sebagai referensi belum tervalidasi, php artisan route:list, php artisan test. Jangan gunakan kredensial produksi. Uji berikut dengan bukti log dan hasil aktual:

| ID | Skenario | Kriteria lulus |
|---|---|---|
| U01 | RBAC kabupaten/kecamatan/desa | Semua akses di luar cakupan ditolak termasuk unduh dan ekspor |
| U02 | NIK/KTA | Duplikasi ditolak termasuk request bersamaan; QR tidak membocorkan NIK |
| U03 | Kegiatan, poskamling, Posyandu, kapasitas, sarpras | Laporan tanpa bukti ditolak; lampiran privat |
| U04 | IPM/IKS | Instrumen IPM disahkan pemilik data; IKS dilabel internal; bukti rusak ditolak |
| U05 | GIS/dashboard/Command Center | Agregasi cocok dengan data sintetis; titik dan wilayah tervalidasi |
| U06 | 112/aduan | Register internal tidak mengklaim dispatch eksternal |
| U07 | XLSX/PDF | File valid, tanpa NIK, tanpa formula injection, scope benar |
| U08 | PWA/AI/API | Tidak cache data privat; AI tidak menerima NIK; integrasi hanya setelah otorisasi |
| U09 | Backup/restore | Restore database dan berkas terisolasi; hash cocok; ukur RPO/RTO |
| U10 | Cleanup | Dry run tidak menghapus; apply ditolak saat aktif; hanya file kedaluwarsa |
| U11 | Keamanan | Audit dependensi, malware, CSRF, session, rate limit, audit log; tidak ada temuan kritis/tinggi terbuka |
| U12 | UAT | Persetujuan tertulis pemilik proses dan Diskominfo sebelum deployment |

Belum ada runtime Laravel, Composer, PDO driver, Docker atau staging. Tidak ada PR/deployment. Katalog PDF belum diperbarui. Cleanup manual bukan otomatis. Prioritas berikutnya adalah staging, bukan penambahan fitur tanpa validasi.

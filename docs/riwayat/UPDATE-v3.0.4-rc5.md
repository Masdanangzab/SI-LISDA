# RC5 — Integritas bukti IPM, 13 Desember 2026
Baseline: RC4. Migrasi tambahan nullable SHA-256, tanpa backfill otomatis. Unggahan langsung dan salinan Evidence Center menyimpan hash; audit membedakan hash valid, salinan valid, legacy dan gagal. Unduhan, pengajuan dan persetujuan internal ditolak jika integritas gagal. Seluruh lampiran laporan diperiksa, termasuk indikator yang berubah menjadi Tidak Ada. Revisi tetap diperbolehkan.

## Staging
Backup database dan kedua penyimpanan privat dahulu. Terapkan overlay ke salinan aplikasi yang sesuai, jalankan `php artisan migrate` hanya pada staging, lalu `php artisan silisda:audit-evidence`. Jangan gunakan installer fresh pada produksi. Uji unggah, unduh, pengajuan, persetujuan oleh akun berbeda, revisi, perubahan berkas berukuran sama, sumber ditolak, dan akses lintas peran. Pastikan log tidak berisi data pribadi. Uji rollback pada salinan; rollback kolom menghilangkan hash baru.

## Batasan
Legacy tanpa hash awal tidak otomatis dipercaya. Belum ada UI penggantian bukti legacy/rusak; laporan terkait dapat terkunci dari pengajuan sampai prosedur rekonsiliasi tersedia. Jangan mengisi hash dari berkas yang belum dibuktikan asalnya. Audit baca-saja; belum ada restore, scanner malware, dashboard audit, atau pengujian Laravel/MySQL. Pemeriksaan hash tidak membuktikan substansi dan tidak menjamin perlindungan terhadap perubahan simultan oleh pihak yang memiliki akses penyimpanan. Skor IPM resmi tidak diaktifkan. Tidak ada perubahan master wilayah atau integrasi eksternal.

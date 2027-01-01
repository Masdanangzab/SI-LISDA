# RC4 — 12 Desember 2026
Baseline RC3. Tambahan command `php artisan silisda:audit-evidence` untuk audit baca-saja dari shell server tepercaya. Memeriksa semua dokumen Evidence Center (termasuk ditolak), salinan IPM yang ditautkan terhadap hash sumber, serta ukuran aktual IPM unggahan lama. IPM lama tanpa hash awal tetap berstatus belum terverifikasi; jangan membuat hash baru dan menganggapnya bukti keaslian historis. Output hanya ID internal dan jumlah; simpan log secara privat. Exit 1 jika ada kegagalan atau bukti lama belum terverifikasi. Tidak ada perubahan DB, scheduler, master wilayah, formula IPM atau penghapusan otomatis. Jalankan saat aktivitas unggahan rendah; audit bukan snapshot konsisten dan bukan scanner malware.

## Staging
Jalankan command setelah instalasi overlay pada salinan staging. Uji dokumen sintetis asli, hilang, perubahan byte, IPM salinan dan unggahan langsung. Cocokkan ID dan exit code. Pulihkan berkas dari backup tepercaya dan audit ulang. Jangan mengubah produksi. Untuk IPM lama, rekonsiliasi dengan sumber asli dan persetujuan verifikator. Audit tidak memblokir submit/review IPM; itu backlog berikutnya bersama hash unggahan baru, dashboard terbatas RBAC, backup/restore dan notifikasi.

## Batasan
Composer dan driver PDO database tidak tersedia. Command Laravel belum dieksekusi. Tes mandiri dan lint dicatat dalam HASIL-UJI-RC4.txt. Tidak ada PR/deployment. Tidak ada perubahan regulasi pada iterasi ini.

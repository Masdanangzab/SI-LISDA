# RC17 — Database probe correctness
Baseline RC16. Probe sebelumnya menerima semua kegagalan sesi kedua, termasuk putus koneksi. RC17 mewajibkan error 1062 SQLSTATE 23000, tepat satu transaksi berhasil, satu baris hasil dan rollback DML. Tambahan pilihan MariaDB 11.4, batas kesiapan eksplisit, log sementara privat. Tidak mengubah skema atau data anggota.

Jalankan pada host staging Docker: `bash staging/mysql-probe.sh mysql` dan `bash staging/mysql-probe.sh mariadb`. `bash staging/test-probe.sh` menguji keputusan runner dengan Docker tiruan, bukan database. Image tag belum dipatok digest. Dua sesi dijalankan bersamaan, tetapi overlap aktual tidak dijamin; perlu tes aplikasi dengan barrier dan transaksi independen. Tidak membuktikan migrasi DDL, RBAC, maupun tabel anggota.

Gerbang P0: build Laravel, audit Composer, migrasi kedua DB, tes HTTP lintas wilayah, konkurensi anggota aktual, restore database dan dokumen, validasi wilayah/IPM resmi. Tidak deploy tanpa UAT dan persetujuan.

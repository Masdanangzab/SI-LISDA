# RC7 — 15 Desember 2026: backup offline dan verifikasi
Utilitas Python 3.12+ dan GPG pada `overlay/ops/backup.py` (setelah instalasi: `ops/backup.py`). Bukan backup otomatis Laravel. Tidak mengubah database atau dokumen asli. Memerlukan mysqldump/mariadb-dump kompatibel server, ruang cukup, direktori scratch privat pada volume terenkripsi, direktori output privat di luar aplikasi, file opsi client 0600, serta kunci publik GPG yang fingerprint-nya diverifikasi secara independen. Jangan gunakan kunci contoh. Kunci privat disimpan terpisah; APP_KEY dan rahasia konfigurasi wajib diarsipkan terpisah dalam vault terenkripsi dengan prosedur akses darurat. Tanpa APP_KEY data NIK tidak dapat dipulihkan.

## Prosedur
1. Pada staging, periksa root disk local dari konfigurasi Laravel; biasanya storage/app/private. Pastikan seluruh disk tambahan tercakup. Buat direktori IPM jika instalasi baru dan memang kosong. Hentikan seluruh penulis (web, worker, scheduler, integrasi, akses DB eksternal); maintenance mode saja tidak cukup. Catat waktu mulai. Gunakan akun dump dengan izin minimal yang diperlukan, tanpa password di command line.
2. Jalankan dari root aplikasi (ganti semua placeholder):
```
python3 ops/backup.py backup --app . --local storage/app/private --output /backup-private/backup-20261215.gpg --defaults /secure/client.cnf --database silisda_staging --recipient FINGERPRINT --scratch /encrypted-scratch --writers-stopped
```
3. Verifikasi dengan kunci privat pada mesin pemulihan terisolasi:
```
python3 ops/backup.py verify /backup-private/backup-20261215.gpg --scratch /encrypted-scratch
```
Manifest memeriksa hash dan ukuran, bukan autentikasi asal backup. Simpan checksum artefak di register terpisah dan gunakan kanal tepercaya; penandatanganan belum tersedia. File sementara plaintext hanya pada volume terenkripsi; penghapusan biasa bukan secure erase. Output yang tertinggal akibat penghentian paksa wajib dianggap tidak sah sampai diverifikasi. Jangan mengaktifkan jadwal tanpa orkestrasi penghentian penulis dan verifikasi.
4. Restore hanya pada server DB terisolasi, kosong, tanpa akses produksi: dump menggunakan --databases sehingga mengandung nama DB asli. Jangan impor ke server yang memiliki DB produksi. Setelah dekripsi dan verifikasi, petugas berwenang mengekstrak arsip tepercaya ke direktori kosong, mengimpor SQL, memulihkan disk local dan IPM, mengatur izin dan APP_KEY dari vault, menjalankan audit evidence, menguji login, dekripsi NIK sintetis, KTA, akses silang wilayah, IPM, dan membandingkan jumlah record serta berkas. Catat waktu dan hasil. Tidak ada restore otomatis atau perintah destruktif dalam utilitas. Lanjutkan layanan sumber setelah backup selesai/gagal sesuai SOP.
5. Usulan RPO 24 jam/RTO 4 jam belum dibuktikan. Retensi, salinan offsite, alert, audit log aplikasi, tanda tangan manifest, penjadwalan dan uji restore DB masih backlog. Tidak ada perubahan master wilayah/IPM atau modul bisnis.

## Pengujian
Lihat HASIL-UJI-RC7.txt. Tes sintetis manifest, perubahan, hilang, ekstra, symlink, traversal dan roundtrip tar. Tidak ada mysqldump, MariaDB/MySQL, Composer atau PDO driver pada lingkungan ini. Backup end-to-end dan restore DB belum diuji. Python tar extraction filter membutuhkan Python 3.12+. 

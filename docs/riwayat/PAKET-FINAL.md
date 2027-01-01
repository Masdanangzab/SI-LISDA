# Paket final pengembangan — RC22 + WA01 + WA02
Tanggal: 1 Januari 2027. Kandidat impor dan review, bukan rilis produksi.

Baseline v3.0.21 RC22 dipertahankan. Kedua patch WhatsApp digabung ke overlay; tes WA01 dan WA02 dipertahankan. Tidak ada endpoint WhatsApp aktif, penyimpanan inbox, otorisasi anggota atau promosi laporan ke database. Jangan gunakan data asli. Installer hanya untuk instalasi baru dengan Composer dan PHP sesuai persyaratan. CI staging tersedia tetapi belum dijalankan pada paket ini di GitHub. Lihat evidence/ untuk tes lokal. Docker dan Composer tidak tersedia pada sesi pengemasan. Validasi wilayah/IPM, UAT, backup/restore dan persetujuan deployment masih wajib.

Import: ekstrak isi folder paket ke checkout branch develop setelah memeriksa diff dan rahasia, commit, push, PR ke staging. Jangan merge otomatis atau deploy. Jalankan CI dan periksa log.

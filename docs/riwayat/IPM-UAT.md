# Checklist UAT dan penerimaan produksi
Status awal: semua pengujian berikut **belum dijalankan** di aplikasi host.

| Kasus | Hasil yang diharapkan |
|---|---|
| Tamu mengakses dashboard / unduh / ekspor | Login atau ditolak |
| Akun tanpa izin view mencoba akses langsung | Ditolak |
| Akun view-only mengirim POST | Ditolak |
| Operator menyimpan kode indikator tidak dikenal | 404 |
| Operator mengunggah file >10 MB atau MIME terlarang | Ditolak |
| Bukti diunggah sebelum jawaban Ada | Ditolak |
| Akses file langsung melalui web | Ditolak |
| Submit 27 dari 28 jawaban | Ditolak |
| Submit jawaban Ada tanpa bukti | Ditolak |
| Submit semua lengkap (data sintetis) | Status diajukan dan terkunci |
| Operator edit setelah submit | Ditolak |
| Pengaju mencoba verifikasi sendiri | Ditolak |
| Verifikator berbeda mengembalikan dengan catatan | Status revisi, dapat diedit |
| Verifikator berbeda menyetujui | Terkunci, disetujui internal |
| Ekspor CSV | 28 baris data dan status yang benar |
| Simulasi | Tidak pernah diberi label nilai IPM resmi |
| Concurrent edit vs submit | Konsisten, tidak ada edit setelah terkunci |
| Backup dan restore DB + evidence | Semua data dan file terpulihkan |
| Uji tampilan mobile / desktop / print | Tidak terpotong, navigasi dapat dipakai |
| Audit keamanan, antivirus, kuota, retensi | Disetujui pengelola TI |

Sebelum produksi: validasi instrumen nasional (bobot konflik, skor opsi, formula, kategori), UAT oleh pengelola Linmas dan Diskominfo, serta keputusan hak akses. Integrasi daerah dan laporan 12 kecamatan adalah backlog berikutnya, bukan fitur paket ini.

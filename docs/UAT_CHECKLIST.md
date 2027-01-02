# Checklist UAT

Belum dijalankan. Kerjakan di staging dengan data sintetis. Hasil diisi **Lulus** atau **Gagal** dengan nomor temuan.

## Semua peran

| No | Skenario dan hasil yang diharapkan | Hasil | Penguji dan tanggal |
|---|---|---|---|
| 1 | Login, ganti kata sandi awal, aktifkan verifikasi dua langkah | | |
| 2 | Hanya menu sesuai peran yang tampil; membuka alamat menu lain ditolak | | |
| 3 | Mode gelap dan tampilan ponsel terbaca | | |

## Anggota

| No | Skenario dan hasil yang diharapkan | Hasil | Penguji dan tanggal |
|---|---|---|---|
| 4 | Kirim laporan patroli dengan foto dan lokasi; nomor laporan diterima | | |
| 5 | Matikan internet, kirim laporan, nyalakan lagi; tepat satu laporan terkirim | | |
| 6 | Perbaiki laporan yang dikembalikan | | |
| 7 | Catat hadir pada tugas hari ini; tugas besok ditolak | | |
| 8 | Unduh KTA; pemindaian QR tidak menampilkan nama atau NIK | | |

## Operator desa

| No | Skenario dan hasil yang diharapkan | Hasil | Penguji dan tanggal |
|---|---|---|---|
| 9 | Tambah anggota; NIK yang sama ditolak | | |
| 10 | Impor Excel dengan satu baris salah; tidak ada yang tersimpan | | |
| 11 | Catat kegiatan, poskamling, dan sarana beserta bukti | | |
| 12 | Data desa lain tidak dapat dibuka, termasuk lewat alamat langsung | | |

## Kecamatan

| No | Skenario dan hasil yang diharapkan | Hasil | Penguji dan tanggal |
|---|---|---|---|
| 13 | Hanya melihat desa binaannya | | |
| 14 | Verifikasi laporan desa; laporan buatan sendiri ditolak | | |

## Verifikator

| No | Skenario dan hasil yang diharapkan | Hasil | Penguji dan tanggal |
|---|---|---|---|
| 15 | Verifikasi, kembalikan, dan tolak laporan dengan catatan | | |
| 16 | Aduan tanpa bukti tidak dapat diverifikasi | | |
| 17 | Periksa pengajuan IPM | | |

## Kabupaten

| No | Skenario dan hasil yang diharapkan | Hasil | Penguji dan tanggal |
|---|---|---|---|
| 18 | Terbitkan, cetak (ukuran kartu dan A4), dan cabut e-KTA; tampilan serta nomor registrasi sesuai contoh | | |
| 19 | Buat penugasan, unduh surat tugas, tutup dengan bukti | | |
| 20 | Angka dashboard, rekap layar, PDF, dan Excel sama | | |
| 21 | Usulkan bobot indeks; tidak dapat menyetujui sendiri | | |

## Pimpinan

| No | Skenario dan hasil yang diharapkan | Hasil | Penguji dan tanggal |
|---|---|---|---|
| 22 | Buka ruang kendali pada layar besar | | |
| 23 | Setujui bobot indeks | | |
| 24 | Baca capaian sasaran | | |

## Auditor

| No | Skenario dan hasil yang diharapkan | Hasil | Penguji dan tanggal |
|---|---|---|---|
| 25 | Buka log audit; tidak dapat mengubah data | | |

## Administrator

| No | Skenario dan hasil yang diharapkan | Hasil | Penguji dan tanggal |
|---|---|---|---|
| 26 | Buat, nonaktifkan, dan atur ulang akun | | |
| 27 | Buka NIK; tindakan muncul di log audit | | |
| 28 | Moderasi aduan publik | | |
| 29 | Buat dan cabut token API | | |

## WhatsApp (setelah aktif)

| No | Skenario dan hasil yang diharapkan | Hasil | Penguji dan tanggal |
|---|---|---|---|
| 30 | Laporan lengkap dari nomor terdaftar tampil di web | | |
| 31 | Nomor tidak dikenal ditolak | | |
| 32 | Pesan berisi NIK ditolak | | |
| 33 | Hasil verifikasi diterima pelapor | | |

## Posyandu dan periode

| No | Skenario dan hasil yang diharapkan | Hasil | Penguji dan tanggal |
|---|---|---|---|
| 39 | Akun Posyandu hanya membuka menu Posyandu; data desa lain ditolak | | |
| 40 | Tambah kader, kirim laporan kegiatan dan pengembangan kapasitas beserta bukti | | |
| 41 | Setelah diperiksa orang lain, angka muncul pada rekap bulanan serta unduhan PDF dan Excel | | |
| 42 | Pilihan bulan dan tahun menyaring daftar, rekap, dan unduhan | | |
| 43 | Usulan perubahan data anggota baru berlaku setelah disetujui operator desa | | |
| 44 | Petugas desa mencatat kegiatan lewat *Buat laporan* tanpa bantuan | | |
| 45 | Petugas menemukan menu yang dicari lewat tab atau *Cari menu* | | |

## Peta (setelah batas resmi aktif)

| No | Skenario dan hasil yang diharapkan | Hasil | Penguji dan tanggal |
|---|---|---|---|
| 34 | Titik di luar desa diberi tanda | | |
| 35 | Kode dan nama desa sesuai | | |

## Server

| No | Skenario dan hasil yang diharapkan | Hasil | Penguji dan tanggal |
|---|---|---|---|
| 36 | Cadangkan dan pulihkan ke server lain | | |
| 37 | HTTPS aktif; /.env dan /storage tidak dapat dibuka | | |
| 38 | Rollback dicoba di staging | | |

## Persetujuan

| Peran | Nama | Keputusan | Tanda tangan dan tanggal |
|---|---|---|---|
| Pemilik proses (Satpol PP dan Damkar) | | | |
| Diskominfo | | | |

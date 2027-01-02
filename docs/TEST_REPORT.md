# Laporan pengujian

2 Januari 2027, versi 3.0.0-rc.32. PHP 8.3.6, MySQL 8.4.13, MariaDB 11.4.14 (juga 10.6 dan 10.11), SQLite, Chromium. Semua data sintetis. Kontainer uji 4 inti dan 15 GB memori, bukan server produksi.

## Tes otomatis

| Basis data | Tes | Lulus | Dilewati | Gagal | Pemeriksaan |
|---|---|---|---|---|---|
| SQLite | 114 | 114 | 0 | 0 | 1.273 |
| MySQL 8.4.13 | 114 | 113 | 1 | 0 | 1.321 |
| MariaDB 11.4.14 | 114 | 113 | 1 | 0 | 1.321 |

MariaDB 10.6 dan 10.11, versi yang umum di hosting bersama, juga lulus pada rc.27 dengan 99 tes yang ada saat itu (98 lulus, 1 dilewati).

Pada MySQL dan MariaDB, satu tes menyimpan laporan, sesi, dan cache bertanggal 2045 untuk memastikan batas 2038 tidak berlaku lagi. Peningkatan basis data berisi 460 baris ke rc.28 mempertahankan seluruh isinya (sidik isi sama sebelum dan sesudah). Pilihan bulan dan tahun diuji di Chromium pada 19 menu.

Yang dilewati adalah `NikMigrationTest`, yang hanya dirancang untuk SQLite. Sebagai pembanding, RC22 asli meluluskan 18 dari 26 tes.

`PageSmokeTest` membuka setiap halaman GET untuk 10 peran dan menolak galat 500 serta direktif Blade yang bocor. Sebanyak 17 skrip `tests/check_*.php` dan 7 tes `ops/test_backup.py` lulus. `composer audit` tidak menemukan kerentanan.

Ulangi: `vendor/bin/phpunit`, dengan variabel `DB_*` untuk MySQL atau MariaDB.

Pemasangan bersih dari ZIP pada MySQL kosong: `composer install`, migrasi, data contoh, dan `optimize` berhasil; login menjawab 200, `/.env` dan `/storage/` tidak dapat dibuka.

## Paket localhost Windows

Diuji dengan PHP 8.3.38 resmi untuk Windows di Wine 9. **Windows 10 atau 11 yang sebenarnya belum diuji.**

| Uji | Hasil |
|---|---|
| Klik dua kali `BUKA-SI-LISDA.bat`, data contoh, di folder bernama `Uji (Dua) & Spasi` | Siap dalam 11 detik |
| Visual C++ Redistributable belum terpasang | Pesan dan tautan unduhan resmi muncul |
| 83 halaman pada desktop dan ponsel; laporan dengan foto dan GPS, verifikasi, unduhan PDF dan Excel | Berhasil. Unduhan Excel semula gagal di Windows dan sudah diperbaiki |
| Peluncur pengunduh PHP (cadangan bila folder `php` hilang) | Unduhan dan sidik jari benar; ekstraksi di Windows belum diuji |
| Folder berisi `.env` server | Ditolak, file tidak diubah |

## Paket hosting

Dipasang mengikuti [HOSTING](HOSTING.md) di Apache 2.4, PHP 8.3, dan MySQL 8.4 dengan HTTPS. Login admin berhasil dan halaman lain terkunci sampai verifikasi dua langkah aktif. `/.env`, log, `vendor`, dan `composer.json` menjawab 404, juga bila domain keliru diarahkan ke akar proyek. Peningkatan basis data rc.26 ke rc.27 berhasil. Pada rc.26, 60 operator desa sintetis yang masuk serempak lalu membuka empat halaman selesai tanpa galat dalam 8,3 detik (median proses masuk 4,6 detik, daftar laporan 0,7 detik) pada mesin 4 inti. Penyedia hosting yang sebenarnya belum diuji.

## Alur hari peluncuran

Pada rc.29, kode diambil dengan `git clone`, dipasang dengan `ops/pasang.sh` ke MySQL kosong memakai akun basis data biasa, lalu dibuka lewat Apache dan HTTPS di Chromium. Semua langkah berikut berhasil:

- admin dibuat, tertahan sampai verifikasi dua langkah aktif, dan diminta kode saat masuk lagi;
- 157 akun desa dan 157 akun Posyandu dibuat, lalu kata sandi awal wajib diganti;
- anggota didaftarkan, NIK ganda ditolak, dan anggota mengirim laporan dengan foto dan lokasi;
- verifikator menerima laporan, titiknya tampil di peta, dan PDF serta Excel terunduh;
- desa lain tidak dapat membuka laporan dan anggota itu, dan akun Posyandu ditolak di luar menunya;
- aduan publik diterima dan masuk antrean moderasi.

Uji ini menemukan peta kosong tanpa saringan tanggal, yang sudah diperbaiki dan diberi tes.

`RobustnessTest` mengirim isian rusak ke semua alamat sebagai empat peran; tidak ada galat 500. Pada data contoh, 618 permintaan ke data wilayah lain oleh lima peran semuanya ditolak dengan 403 atau 404.

## Pemindahan data RC22

`UpgradeFromRc22Test` membuat skema RC22 berisi data sintetis lalu menaikkannya di SQLite, MySQL, dan MariaDB. Jumlah baris, rincian laporan, NIK, dan hubungan bukti tetap utuh.

## Peramban

| Uji | Hasil |
|---|---|
| 83 halaman pada desktop 1440, tablet 820, ponsel 375, dan mode gelap | Tidak ada galat JavaScript, luapan mendatar, isian tanpa label, atau ID ganda |
| Laporan saat luring, dari formulir dan halaman luring | Masing-masing tepat satu laporan di server setelah daring |
| Isi cache peramban | Hanya berkas statis |
| PDF rekap, laporan, surat tugas, dan KTA | Terbentuk dan diperiksa secara visual |

`IpmYearTest` memastikan tahun tidak tampil pada halaman IPM dan ekspornya, penilaian baru menyalin instrumen, dan perubahan bobot hanya berlaku untuk satu penilaian. `TrantibTest` menguji urutan tahap, tenggat, pembatasan wilayah, dan kerahasiaan nama pihak. `LaunchTest` menguji halaman depan, akun sekaligus, dan pemeriksaan kesiapan.

`PosyanduTest` menguji kader, batas desa, hitungan rekap bulanan, impor, pengingat, dan akun khusus Posyandu. `SimLinmasTest` menguji usulan perubahan data, kelompok rentan, dan laporan pemilihan.

Membuat 156 akun desa beserta berkas Excel-nya selesai dalam 2,7 detik.

Tangkapan layar: [tangkapan-layar](tangkapan-layar/README.md).

## Cadangan dan pemulihan

| Basis data | Tabel identik | Berkas bukti | NIK terbaca | Waktu |
|---|---|---|---|---|
| MySQL | 50 dari 50 | Identik | Ya | 11 detik |
| MariaDB | 50 dari 50 | Identik | Ya | 12 detik |

Percobaan pertama MySQL berbeda pada 8 tabel karena aplikasi masih menerima laporan selama pencadangan. Setelah penulisan dihentikan, hasilnya identik.

## Kinerja

MySQL dengan 6.176 anggota dan 60.188 laporan, server bawaan PHP, median 4 permintaan:

| Halaman | Waktu |
|---|---|
| Dashboard | 406 ms |
| Semua laporan | 262 ms |
| Data peta (1,3 MB) | 128 ms |
| Daftar anggota | 43 ms |
| Rekap tahunan / Excel / PDF | 34 / 53 / 160 ms |
| Rekap pemantauan | 465 ms |
| Data dasar indeks | 478 ms |
| Ekspor anggota Excel | 513 ms |
| Semua laporan, 4 pengguna serempak | 370 ms, p95 392 ms |

Halaman lain yang diukur di bawah 350 ms. Daya tampung banyak pengguna di server sebenarnya belum diketahui.

## Belum diuji atau terhambat

| Pengujian | Keadaan |
|---|---|
| WhatsApp dengan akun dan nomor Meta | TERHAMBAT: kredensial |
| Gambar peta dasar | BELUM DIUJI: jaringan uji memblokir penyedia |
| Batas desa resmi | TERHAMBAT: berkas belum ada |
| AI eksternal | TERHAMBAT: kunci dan persetujuan |
| GPS dan PWA di ponsel sungguhan, Safari, Firefox | BELUM DIUJI |
| Pembaca layar | BELUM DIUJI; hanya label dan struktur yang diperiksa |
| Komputer Windows 10 atau 11 sungguhan | BELUM DIUJI; hanya Wine |
| Penyedia hosting dan VPS sungguhan | BELUM DIUJI; hanya Apache di kontainer |
| GitHub Actions | Lihat tab Actions di repository |
| Uji penetrasi independen | BELUM DIUJI |
| UAT pengguna | BELUM DIUJI |

## Kode wilayah untuk nomor registrasi (rc.30)

Kode 12 kecamatan dan 157 desa/kelurahan pada master aplikasi dibandingkan dengan empat kumpulan data publik yang menyatakan bersumber dari Kemendagri. Semua kode sama; hanya ejaan tiga nama desa berbeda pada salah satunya. Lampiran asli Kepmendagri 300.2.2-2138/2025 dan perubahannya 300.2.2-2430/2025 tidak dapat dibuka dari lingkungan uji, jadi pencocokan dengan dokumen resmi masih perlu dilakukan petugas.

## Menu ringkas (rc.31)

Semua alamat pada menu rc.30 dibandingkan dengan menu baru untuk 10 peran. Tidak ada alamat yang hilang. Jumlah menu utama administrator turun dari 56 menjadi 19, operator desa dari 43 menjadi 18.

## Kop surat (rc.32)

PDF dari aplikasi dibandingkan dengan berkas Word yang diubah ke PDF oleh LibreOffice. Jarak mendatar antarkata sama, susunan, ukuran huruf, dan garis sama. Excel rekap dengan 3, 5, dan 12 kolom diperiksa melalui LibreOffice. BELUM DIUJI: Microsoft Excel dan pencetakan di kertas.

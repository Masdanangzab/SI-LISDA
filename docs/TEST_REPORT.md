# Laporan pengujian

1 Januari 2027, versi 3.0.0-rc.23. PHP 8.3.6, MySQL 8.4.13, MariaDB 11.4.14, SQLite, Chromium. Semua data sintetis. Kontainer uji 4 inti dan 15 GB memori, bukan server produksi.

## Tes otomatis

| Basis data | Tes | Lulus | Dilewati | Gagal | Pemeriksaan |
|---|---|---|---|---|---|
| SQLite | 74 | 74 | 0 | 0 | 637 |
| MySQL 8.4.13 | 74 | 73 | 1 | 0 | 628 |
| MariaDB 11.4.14 | 74 | 73 | 1 | 0 | 628 |

Yang dilewati adalah `NikMigrationTest`, yang hanya dirancang untuk SQLite. Sebagai pembanding, RC22 asli meluluskan 18 dari 26 tes.

`PageSmokeTest` membuka setiap halaman GET untuk 9 peran dan menolak galat 500 serta direktif Blade yang bocor. Sebanyak 17 skrip `tests/check_*.php` dan 7 tes `ops/test_backup.py` lulus. `composer audit` tidak menemukan kerentanan.

Ulangi: `vendor/bin/phpunit`, dengan variabel `DB_*` untuk MySQL atau MariaDB.

Pemasangan bersih dari ZIP pada MySQL kosong: `composer install`, migrasi, data contoh, dan `optimize` berhasil; login menjawab 200, `/.env` dan `/storage/` tidak dapat dibuka.

## Peramban

| Uji | Hasil |
|---|---|
| 55 halaman pada desktop 1440, tablet 820, ponsel 375, dan mode gelap | Tidak ada galat JavaScript, luapan mendatar, isian tanpa label, atau ID ganda |
| Laporan saat luring, dari formulir dan halaman luring | Masing-masing tepat satu laporan di server setelah daring |
| Isi cache peramban | Hanya berkas statis |
| PDF rekap, laporan, surat tugas, dan KTA | Terbentuk dan diperiksa secara visual |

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
| Migrasi basis data RC22 yang berisi data | BELUM DIUJI |
| Instalasi Windows, hosting bersama, dan VPS | BELUM DIUJI |
| GitHub Actions | Lihat tab Actions di repository |
| Uji penetrasi independen | BELUM DIUJI |
| UAT pengguna | BELUM DIUJI |

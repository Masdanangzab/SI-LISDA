# Kebijakan keamanan

## Melaporkan celah

Laporkan langsung kepada administrator aplikasi atau tim keamanan Diskominfo, bukan melalui issue terbuka. Sertakan langkah kejadian tanpa data anggota. Alamat kontak resmi perlu ditetapkan instansi.

## Pengamanan yang diterapkan

| Risiko | Penanganan | Bukti uji |
|---|---|---|
| Akses lintas wilayah | Kueri dibatasi `App\Support\Access`; peran tak dikenal ditolak | `AccessMatrixTest`, `MembersCardsTest` |
| Kebocoran NIK | Terenkripsi AES-256; HMAC untuk duplikasi; disamarkan di layar; hanya admin dapat membuka dan tercatat; tidak ada pada QR, ekspor, API | `MemberPrivacyTest`, `MembersCardsTest` |
| QR KTA | Halaman publik hanya menampilkan status kartu | `MembersCardsTest` |
| Tebak kata sandi | 5 percobaan per menit per email dan 30 per alamat | `SecurityApiTest` |
| Kata sandi awal | Wajib diganti pada login pertama | `MembersCardsTest` |
| Pengambilalihan akun | TOTP; dapat diwajibkan per peran; kode tidak dapat dipakai ulang | `SecurityApiTest` |
| Injeksi SQL dan XSS | Kueri berparameter, keluaran di-escape, CSP dengan nonce | `SecurityApiTest` |
| CSRF dan clickjacking | Token CSRF, `frame-ancestors 'none'` | `SecurityApiTest` |
| Berkas berbahaya | Jenis diperiksa dari isi; gambar dibuat ulang sehingga EXIF dan muatan tersembunyi hilang; disimpan di luar `public/` | `MembersCardsTest`, `ReportFlowTest` |
| Bukti diubah | SHA-256 dicatat; periksa dengan `silisda:audit-evidence` | Uji pemulihan |
| Formula pada ekspor | Sel berawalan formula dinetralkan | `tests/check_*` |
| Webhook palsu dan berulang | HMAC dan ID pesan unik | `WhatsAppFlowTest` |
| API berlebihan | Cakupan token, wilayah akun, batas laju, audit | `SecurityApiTest` |
| Cache publik | Halaman data `no-store`; service worker hanya menyimpan berkas statis | Uji peramban |
| Menyetujui pekerjaan sendiri | Ditolak pada laporan, bukti IPM, dan bobot indeks | `ReportFlowTest`, `SecurityApiTest` |
| Dependensi rentan | `composer audit` pada CI; tidak ada temuan pada 1 Januari 2027 | CI |

## Hak akses

| Kewenangan | Peran |
|---|---|
| Mengelola akun, wilayah, token, moderasi aduan | Super Administrator |
| Menambah dan mengubah data operasional | Admin, kabupaten, kecamatan, desa, kepala pelaksana (modul terbatas) |
| Mengubah anggota | Admin, kabupaten, kecamatan, desa |
| Menerbitkan KTA | Admin, kabupaten |
| Memverifikasi laporan orang lain | Admin, kabupaten, verifikator, kecamatan, desa |
| Menerbitkan penugasan | Admin, kabupaten, kecamatan, kepala pelaksana |
| Melihat audit | Admin, auditor |
| Mengisi IPM / memverifikasi IPM | Admin dan kabupaten / verifikator |
| Menyetujui bobot indeks | Admin, pimpinan |
| Portal anggota | Anggota, hanya data miliknya |
| Menu Posyandu saja | Operator Posyandu, hanya desanya |

Kecamatan hanya menjangkau desanya; desa dan kepala pelaksana hanya wilayahnya sendiri.

## Data pribadi

NIK, alamat, nomor HP, kontak pelapor, dan isi pesan WhatsApp disimpan terenkripsi. Nama, tanggal lahir, dan foto tidak dienkripsi per kolom, tetapi dibatasi peran dan wilayah. AI, bila diaktifkan, hanya menerima angka agregat kabupaten.

Isi pesan WhatsApp dihapus setelah 30 hari. Bukti yang melewati masa simpan hanya didaftarkan; pemusnahan dilakukan admin dengan alasan tercatat.

## Risiko yang masih terbuka

| Risiko | Tindak lanjut |
|---|---|
| Belum ada uji penetrasi independen | Minta Diskominfo atau BSSN sebelum produksi |
| Berkas PDF dan MP4 tidak dipindai antivirus | Pasang ClamAV di server dan pindai folder bukti |
| MFA dapat dimatikan melalui konfigurasi | Wajibkan `SILISDA_MFA_ROLES` di produksi |
| Laporan luring di ponsel tidak terenkripsi | SOP kunci layar; laporan hilang dari ponsel setelah terkirim |
| Admin dapat mengubah data dan log di tingkat basis data | Kirim log ke server terpisah; batasi akun basis data |
| `style-src` mengizinkan gaya sebaris | Dampak rendah; rapikan pada versi berikutnya |

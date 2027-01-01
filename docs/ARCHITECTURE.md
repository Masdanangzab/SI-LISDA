# Arsitektur

Laravel 13, PHP 8.3+, Blade, CSS dan JavaScript lokal tanpa proses build, MySQL/MariaDB.

```mermaid
flowchart LR
  W[Web petugas] --> RS
  P[Portal anggota dan PWA] --> RS
  A[API v1] --> RS
  M[Aduan masyarakat] -->|moderasi| RS
  WA[WhatsApp Cloud API] --> H[Webhook HMAC] --> I[(Kotak masuk)] --> J[Antrean] --> C[Percakapan] --> RS
  RS[ReportService] --> DB[(silisda_records)]
  RS --> F[(Bukti privat + SHA-256)]
  DB --> V[Verifikasi petugas lain] --> D[Dashboard, peta, rekap, indeks]
  RS --> N[Notifikasi dan balasan WhatsApp]
```

## Keputusan utama

| Keputusan | Alasan |
|---|---|
| Satu tabel laporan untuk semua kanal | Satu kali lapor, satu nomor, satu antrean verifikasi. `App\Services\ReportService` adalah satu-satunya jalan membuat, mengubah, dan memverifikasi laporan. |
| `silisda_record_links` untuk menu terkait | Ronda malam tampil di Kegiatan dan Poskamling tanpa baris ganda sehingga rekap tidak menghitung dua kali. |
| Status verifikasi terpisah dari status penanganan | Laporan darurat dapat ditangani sebelum selesai diverifikasi. |
| Pembuat tidak dapat memverifikasi laporannya sendiri | Pemisahan tugas sesuai proposal 5.1. |
| Mengubah laporan terverifikasi mengembalikannya ke antrean | Angka resmi selalu berasal dari isi yang telah diperiksa. |
| Wilayah dihitung di `App\Support\Access` | Semua kueri dan unduhan memakai aturan yang sama; peran tidak dikenal ditolak. |

## Susunan kode

| Lokasi | Isi |
|---|---|
| `app/Services/ReportService.php` | Siklus laporan, bukti, revisi, notifikasi |
| `app/Services/WhatsApp/` | Percakapan, kotak keluar |
| `app/Jobs/` | Pemrosesan pesan, unduh foto, kirim balasan |
| `app/Support/Scope.php` | Peran dan kewenangan |
| `app/Support/Members.php`, `Cards.php` | Anggota, NIK, KTA |
| `app/Support/Stats.php` | Agregat dashboard |
| `app/Support/UploadGuard.php` | Pemeriksaan isi berkas dan pembersihan gambar |
| `config/laporan.php` | Jenis laporan dan menu tujuannya |
| `config/silisda.php` | Modul dan isian |
| `public/silisda*.js` | Antarmuka, peta, service worker |

## PWA dan mode luring

Service worker hanya menyimpan berkas statis dan halaman luring. Halaman berisi data tidak pernah disimpan. Laporan yang ditulis saat luring disimpan di IndexedDB perangkat beserta foto, dikirim saat daring dengan `client_uuid`, dan dihapus dari perangkat setelah diterima server. Kiriman ulang dengan `client_uuid` yang sama tidak membuat laporan baru. Antrean terikat pada akun; logout memberi peringatan bila masih ada laporan yang belum terkirim.

Laporan luring tersimpan tanpa enkripsi di perangkat sampai terkirim. Anggota perlu memakai kunci layar.

## Proses latar

| Jadwal | Perintah | Tujuan |
|---|---|---|
| Terus-menerus | `queue:work` | Pesan WhatsApp, foto, balasan |
| 10 menit | `silisda:wa-recover` | Memulihkan pekerjaan yang tertinggal |
| 07.00 | `silisda:refresh-alerts` | Peringatan dini administratif |
| 01.30 | `silisda:retention` | Menghapus isi pesan lama dan mendaftar bukti lewat masa simpan |
| Harian | `sanctum:prune-expired` | Menghapus token API kedaluwarsa |

Semua waktu memakai Asia/Makassar (WITA).

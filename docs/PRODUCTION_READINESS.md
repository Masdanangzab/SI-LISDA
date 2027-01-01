# Kesiapan produksi

**Status: Release Candidate, Staging Ready. Belum siap produksi.**

| Syarat | Keadaan |
|---|---|
| Aplikasi berjalan dan tes lulus di MySQL dan MariaDB | Terpenuhi |
| Pembatasan peran dan wilayah diuji | Terpenuhi |
| Cadangan dapat dipulihkan | Terpenuhi pada data sintetis |
| Dokumentasi | Tersedia |
| Paket hosting berjalan di Apache, PHP 8.3, dan MySQL 8.4 | Terpenuhi di kontainer; penyedia hosting sebenarnya belum diuji |
| CI lulus di GitHub | Lihat tab Actions |
| Staging di server instansi dengan HTTPS | Belum |
| UAT setiap peran | Belum |
| Uji keamanan independen | Belum |
| Kode wilayah dicocokkan dengan keputusan terbaru | Belum |
| Migrasi data RC22 | Teruji dengan data sintetis; data sungguhan, bila ada, tetap dicoba dahulu pada salinan |
| MFA wajib dan SOP akun | Belum |
| Kebijakan privasi, masa simpan, dan dasar pemrosesan NIK | Belum |
| Jadwal cadangan, penyimpan kunci, dan pemantauan | Belum |
| Persetujuan pemilik proses dan Diskominfo | Belum |

## Syarat per fitur

Fitur berikut dapat menyusul dan tetap mati sampai syaratnya ada.

| Fitur | Yang diperlukan dari instansi |
|---|---|
| WhatsApp | Akun Meta Business, nomor resmi, persetujuan biaya, uji pilot |
| Peta batas desa | GeoJSON resmi |
| Citra satelit | Layanan berlisensi |
| Aduan publik | SOP moderasi dan petugas |
| KTA resmi | Desain, logo, dan pejabat pengesah |
| Skor IPM resmi | Jumlah skala Likert (k), arti tiap skala, dan pengesahan nilai. Rumus dan bobot sudah diterapkan |
| AI | Persetujuan, anggaran, kunci API |
| Integrasi 112, SIM LINMAS, Diskominfo | Otorisasi dan spesifikasi |

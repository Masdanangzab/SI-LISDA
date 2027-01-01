# SI-LISDA Ultimate 3.0.0 RC1 — 10 Desember 2026

Dikembangkan dari arsip v2.0.0 Preview, bukan dari repository atau aplikasi terpasang. Kandidat rilis untuk instalasi/pengujian; bukan sertifikasi siap produksi. Semua menu lama dipertahankan. Tidak ada data pribadi, akun, token atau API key di paket.

## Perubahan terimplementasi dalam kode
- IKS pilot 7 indikator sesuai komposisi usulan 25/20/15/15/10/10/5. Periode bulanan selesai, pembilang dan penyebut dengan referensi sumber, nilai 0–100, batas maksimum target, tidak dihitung jika penyebut nol atau data kurang. Operator mengajukan, verifikator berbeda menyetujui/mengembalikan. Nilai pilot bukan indikator pemerintah yang disahkan; dokumen sumber diperiksa manual. Penilaian belum otomatis seluruhnya.
- Struktur lima regu per desa/kelurahan dengan satu regu aktif per anggota (asumsi model awal), kepala regu aktif maksimal satu per regu. Susunan yang sudah pindah wilayah tidak dianggap aktif pada wilayah baru sebelum koreksi. Tidak menggantikan SK resmi.
- Snapshot peringatan administratif harian: belum ada laporan kegiatan bulan berjalan, aduan menunggu verifikasi, pos rusak, anggota dengan isian administratif belum lengkap. Laravel scheduler 07.00 WITA. Bukan pemantauan kejadian langsung; bukan notifikasi SMS/WA atau prediksi gangguan.
- IPM: admin/kabupaten dapat menautkan salinan evidence yang diterima verifikator dari Evidence Center dengan tahun dan indikator yang cocok, pemeriksaan ukuran, MIME, SHA256 dan duplikasi sumber. Jawaban Ada tetap diperlukan; validasi IPM tetap dilakukan terpisah. Tidak mengubah formula resmi yang belum disahkan.
- AI generatif: adapter Responses API opsional untuk administrator, topik tetap, hanya rentang agregat kabupaten. Tidak ada input bebas atau akses SQL/tool, NIK, data individu, teks dokumen maupun lokasi yang dikirim. `store:false` tidak menjamin zero retention; persetujuan pengolahan data, anggaran dan kontrak harus ditelaah. Rekomendasi harus diperiksa manusia; tidak digunakan untuk keputusan tentang individu atau penindakan. Asisten aturan lama tetap tersedia tanpa API.
- PWA: ikon PNG dan SVG, manifest, cache statis versioned dan halaman offline; data pribadi dan halaman login/dashboard tidak dicache. GPS Poskamling diambil hanya setelah operator menekan tombol dan memberi izin; akurasi ditampilkan dan dapat dikoreksi manual. Tidak tersedia sinkronisasi offline data operasional, background location atau push notification.

## Matriks rilis dan pembatasan
| Area | Kode | Syarat produksi |
|---|---|---|
| NIK/KTA | Validasi 16 digit, HMAC unik, enkripsi, QR status; cetak draf | Uji konkuren, desain kartu resmi dan pengesahan, retensi |
| Wilayah | 12 kecamatan, 157 kode desa/kelurahan, koreksi admin | Cocokkan sumber resmi, geometri terbaru |
| GIS | Google Hybrid, 3 tema, tabel dan filter | API key/billing/referrer, GeoJSON resmi, uji koordinat; bukan citra live |
| IPM | 28 indikator 2026, dokumen privat, verifikasi, simulasi | Validasi bobot dan formula resmi, form nasional, versi tahun berikutnya |
| IKS | Rubrik pilot, input angka dan verifikasi | Pengesahan rubrik, validasi target/denominator, fairness dan prosedur N/A |
| 112 | Menu terpisah dan register koordinasi | Otorisasi operator resmi, tidak ada dispatch/API 112 |
| Command Center/EWS | Agregat dan peringatan terjadwal | Scheduler, load test, peringatan dan prosedur penanganan |
| Administrasi | Regu, penugasan, absensi, cetak draf, evidence | Template tata naskah lengkap, tanda tangan resmi belum tersedia |
| Portal publik | Moderasi dan pelacakan | Default off; uji privasi, SOP, mitigasi spam, aksesibilitas |
| PWA | Instalasi jika browser mendukung, GPS, offline statis | HTTPS, uji Android/iOS, sinkronisasi offline belum dibuat |
| AI | Adapter agregat dengan fallback lokal | Default off; key/model/billing, persetujuan tata kelola, pengujian respons |
| Inovasi | Register ukuran manfaat | Baseline dan bukti nyata, survei, paket replikasi, evaluasi |
| Interoperabilitas | Ekspor CSV/GeoJSON | API SIM LINMAS/112/SPBE belum tersedia; otorisasi dan kontrak data |

## Instalasi dan pembaruan
Instalasi baru: ikuti README. Untuk instalasi v2 yang sudah berjalan, **jangan jalankan installer ke folder lama**, jangan menimpa `.env`, APP_KEY, basis data, atau berkas privat. Buat salinan staging dan backup yang telah diuji pemulihannya. Tinjau diff overlay v2→v3, terapkan melalui branch Git dengan review pengembang, jalankan migration dan test pada DB sintetis terpisah. Jangan jalankan `migrate:fresh`, jangan reseed laporan produksi. Uji `php artisan route:list`, `php artisan migrate:status`, `php artisan test`, `php artisan silisda:refresh-alerts`. Backup dan rollback harus disetujui sebelum deployment. Jangan menggunakan perintah rollback migrasi di produksi tanpa rencana retensi data baru.

Konfigurasi opsional `.env` (contoh tanpa kredensial):
```
SILISDA_AUTOMATION_ENABLED=true
SILISDA_AI_ENABLED=false
SILISDA_AI_KEY=
SILISDA_AI_MODEL=
GOOGLE_MAPS_BROWSER_KEY=
SILISDA_PUBLIC_INTAKE=false
```
AI hanya diaktifkan setelah persetujuan instansi, model yang tersedia di akun dan kredensial dimasukkan oleh admin server. Jangan commit rahasia. Jalankan `php artisan config:clear` lokal setelah edit. Produksi gunakan config cache sesuai prosedur. Referensi API: https://platform.openai.com/docs/api-reference/responses/create.

Scheduler: `php artisan schedule:list`, uji `php artisan silisda:refresh-alerts` pada staging. Cron server Linux (sesuaikan path dan user): `* * * * * cd /path/si-lisda && php artisan schedule:run >> /dev/null 2>&1`. Pastikan log/monitoring job tersedia dan cache lock berfungsi. Dokumentasi: https://laravel.com/docs/13.x/scheduling.

## Gerbang rilis wajib
1. Composer install dan lockfile, ekstensi PHP, database MySQL/MariaDB staging, migration lengkap, seeder master pada DB baru.
2. Semua Feature Test, uji browser & mobile, uji akses lintas wilayah, CSRF, XSS, CSV injection, race NIK/KTA, evidence, status akun, keamanan upload dan audit log.
3. Uji GIS dengan sumber resmi dan API key terbatas; uji scheduler dan tidak adanya data palsu.
4. Uji beban, backup/restore terenkripsi, peninjauan dependency, MFA admin dan kebijakan retensi; SOP insiden dan privasi.
5. UAT operator dan verifikator, panduan pengguna, persetujuan DiskominfoSP. Integrasi eksternal dan AI ditahan hingga lolos persyaratan masing-masing.

Pemeriksaan lint dan tes logika murni tidak menggantikan pengujian Laravel atau UAT. Tidak ada klaim status produksi sebelum hasil aktual tersedia.

# SI-LISDA Ultimate — v2.0.0 Preview (integrasi tahap lanjut)
Dikembangkan dari v1.3.0 RC. Tidak mengganti nama resmi SI-LISDA. Ini bukan v3.0.0 final dan bukan hasil instalasi produksi. Satu paket overlay Laravel, instalasi baru, data uji sintetis. Ketentuan ini mengesampingkan pernyataan status di dokumentasi lama.

## Perubahan kode
- Command Center: agregat aktual menurut cakupan akun, filter bulan, peringatan laporan, Poskamling rusak dan aduan menunggu. Status anggota/pos saat ini; bukan snapshot historis. EWS berbasis aturan, bukan prediksi kerawanan.
- Evidence Center privat: upload PDF/JPG/PNG <=10 MB, hash SHA-256 unik per wilayah/tahun, metadata, relasi opsional register, verifikasi terpisah, audit unduh. Dokumen diterima internal tidak otomatis memenuhi IPM. Pemindaian malware, retensi, penggantian versi, kuota dan kebijakan akses dokumen khusus wajib sebelum produksi.
- Penugasan dan absensi: draf, anggota direncanakan, persetujuan aktivasi internal oleh admin, hadir/tidak hadir, penutupan, pembatalan, cetak daftar. Bukan surat tugas disahkan; anggota pindah/tidak aktif perlu penyelesaian admin. Tidak ada tanda tangan elektronik.
- QR Poskamling: URL profil internal; autentikasi dan otorisasi wilayah wajib; tidak menampilkan lokasi pribadi. Tidak mengubah KTA dan aturan NIK.
- IKS: tabel data dasar, tidak menghitung skor gabungan sampai rubrik disahkan dan kualitas denominator diuji.
- Calon evidence IPM: pemetaan jenis register 2026 ke kode indikator; tidak mengubah jawaban atau nilai resmi. Bukti harus diperiksa manual, tidak menjamin semua 28 indikator otomatis terisi.
- Innovation Performance Center: catat waktu rekap, penggunaan kertas dan kepuasan dengan tanggal/sumber. Tidak menyatakan capaian atau baseline sebelum pengukuran.
- PWA awal: manifest, service worker cache hanya aset statis dan halaman offline. Tidak cache NIK, evidence, halaman autentikasi, atau draf sensitif; belum ada offline sync, GPS/kamera khusus atau notifikasi push.
- Portal publik: default OFF (`SILISDA_PUBLIC_INTAKE=false`). Jika dibuka di staging setelah review, pengaduan non-darurat tanpa identitas, deskripsi terenkripsi, kode lacak acak disimpan sebagai hash, rate-limit, admin moderasi, ringkasan nonpribadi masuk register internal berstatus menunggu. Pelacakan hanya status moderasi; bukan status dispatch 112. Wajib persetujuan instansi, kebijakan privasi, retensi, kapasitas dan uji abuse sebelum diaktifkan.
- Asisten internal berbasis aturan, bukan AI generatif. Agregat sesuai cakupan akun, tidak menggunakan API eksternal. AI generatif dan sumber bukti keputusan belum diimplementasikan.

## Checklist release Ultimate v3.0.0 (belum tercapai)
| Area | Status saat ini | Syarat selesai |
|---|---|---|
| Runtime & database | Belum diuji | Instalasi Composer, migrate dan seed pada DB uji, php artisan test, route:list, Blade render, uji konkurensi NIK & transaksi |
| Wilayah/GIS | Master referensi sudah disertakan | Validasi Pemkab, Google Maps key terbatas origin/kuota, GeoJSON resmi, uji peta dan koordinat |
| Administrasi | Register penugasan, bukti dan absensi tersedia | Regu/profil lengkap, persetujuan berjenjang, template SK/BAST/sertifikat resmi, PDF/XLSX, notifikasi, QR Poskamling disahkan |
| Mobile/public | PWA dasar dan intake uji coba off | Aksesibilitas HP, uji jaringan, offline aman, GPS/kamera, helpdesk, retensi, survei dan anti-abuse |
| Command & EWS | Agregat dan peringatan dasar | Parameter configurable, workflow eskalasi, monitoring historis, analisis risiko yang tervalidasi |
| IKS | Data dasar | Rubrik/denominator, validasi fairness, persetujuan bobot, uji data kosong |
| IPM | 28 indikator + kandidat | Formula resmi & pilihan jawaban dikonfirmasi, tautan evidence lintas modul tervalidasi, instrumen tahunan |
| Interoperabilitas | Belum terhubung | Perizinan API, SIM LINMAS, DiskominfoSP, 112, autentikasi dan uji integrasi |
| Dampak inovasi | Register pengukuran awal | Baseline sah, survei, pengukuran indikator lain, SOP, dokumentasi dan paket replikasi |
| AI | Asisten aturan | Review privacy, akses read-only, grounding, human review dan evaluasi sebelum LLM |
| Keamanan | Kontrol dasar kode | MFA, audit eksternal, scanner malware, backup/restore, rotasi kunci NIK aman, retensi, uji beban, pengujian penanganan insiden |
| Final | Belum siap produksi | UAT resmi, persetujuan deployment, alih pengetahuan dan pemeliharaan |

## Eksekusi berikutnya
1. Instalasi staging memakai README dan `install.php` di folder baru. Jangan timpa proyek berjalan. Konfigurasi database kosong, seed wilayah dan IPM, admin interaktif. Jangan pakai data nyata. Untuk upgrade, review migration/overlay dengan Git di branch terpisah dan backup, bukan copy paksa.
2. Jalankan test logika dan semua Feature Test pada database TEST terpisah; cek seluruh route dan rendering. Feature Test baru `UltimateAccessTest.php` belum dijalankan di sini.
3. Perbaiki bug runtime yang ditemukan sebelum melanjutkan tahap lainnya. Verifikasi storage local benar-benar privat; jangan symlink. Konfigurasi HTTPS dan review PWA. Jangan aktifkan portal publik sebelum approval.
4. Source code Laravel tetap membutuhkan Composer, ekstensi PHP dan database; paket tidak memuat vendor/lock runtime. Kunci APP_KEY tidak boleh diganti sembarangan karena enkripsi dan HMAC NIK lama. Uji backup/restore sebelum produksi.

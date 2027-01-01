# Master Plan SI-LISDA Ultimate 2027–2029 — disetujui pengguna 10 Desember 2026
Nama resmi tetap SI-LISDA (Sistem Informasi Satlinmas Satu Data) Kabupaten Tanah Bumbu. Semua rekomendasi diterima sebagai ruang lingkup pengembangan; bukan klaim implementasi, persetujuan instansi, ataupun komitmen tanggal rilis. Versi di bawah merupakan urutan kerja yang diusulkan, dapat berubah setelah UAT. Baseline 1.2.0 dipertahankan; 1.3.0 RC memulai kualitas data dan peringatan operasional.

| Tahap | Backlog | Kriteria penerimaan |
|---|---|---|
| 1.3 | Instalasi runtime, profil anggota, struktur/regu, verifikasi berjenjang, dashboard eksekutif, Smart Data Validation, monitoring wilayah, penguatan NIK/KTA | Migration dan feature test lulus di DB uji, peran dan wilayah deny-by-default, NIK unik saat request bersamaan, koreksi wilayah tidak memutus relasi, data sensitif tidak bocor; dashboard angka aktual dan empty state |
| 1.4 | Digital Evidence Center, bank regulasi, surat tugas, SK draf, daftar hadir, sertifikat, laporan, BAST, absensi digital, penugasan, QR Poskamling, notifikasi | Dokumen versioned, akses privat, audit, persetujuan pejabat, tidak ada tanda tangan palsu; bukti dukung tervalidasi, QR tidak mengungkap data pribadi; notifikasi dapat diatur |
| 1.5 | Mobile PWA, GPS, kamera, KTA, draf offline, portal pengaduan publik, pelacakan aduan, 112 terpisah, survei kepuasan, aksesibilitas, mode hemat kuota, helpdesk dan panduan | Uji HP dan jaringan terbatas, tidak cache NIK/dokumen sensitif, izin GPS, deduplikasi sinkronisasi, rate-limit, pengaduan bukan kanal darurat, tidak mengklaim terhubung 112 resmi |
| 1.6 | Command Center, EWS berbasis aturan, GIS Hybrid, peta potensi gangguan/keaktifan/Poskamling, lapisan agregat anggota, sarpras, Posyandu, kejadian, kebutuhan pembinaan, monitoring tindak lanjut | API Google Maps berizin dan GeoJSON sah, batas/citra tidak diklaim live, data terverifikasi, filter waktu/wilayah, bedakan nol laporan dan tidak ada kejadian, tidak tampilkan alamat individu secara publik |
| 1.7 | Indeks Keaktifan Satlinmas (IKS) internal, penghargaan dan pembinaan | Definisi indikator, denominator, sumber, periode dan target diuji; bobot usulan 25/20/15/15/10/10/5 ditetapkan melalui review; pisahkan dari IPM Kemendagri, jangan menghukum desa yang kekurangan data |
| 1.8 | Smart IPM 28 indikator, evidence lintas modul, analisis gap, API resmi, SIM LINMAS dan DiskominfoSP, koordinasi 112 | Bukti merupakan calon sampai diverifikasi, deduplikasi, instrumen tahunan, formula resmi divalidasi sebelum aktivasi, API berizin dan uji integrasi |
| 1.9 | Innovation Performance Center, survei, baseline sebelum/sesudah, open data agregat, SOP, dokumentasi inovasi, paket replikasi dan data dictionary | Bukti dampak terukur dan bertanggal, target bukan realisasi; agregasi dan kontrol pengungkapan, paket replikasi tanpa data pribadi |
| 2.0 | AI Decision Support dan asisten administrasi | Read-only by default, scope server-side, sumber data dan jejak audit, anonimisasi, tinjauan manusia, tanpa NIK atau dokumen pribadi ke AI eksternal tanpa dasar dan pengamanan |
| 3.0 | Ekosistem Ultimate | UAT menyeluruh, audit keamanan, uji backup/restore, performa, SLA, alih pengetahuan, persetujuan produksi, evaluasi manfaat |

## Gerbang rilis dan keamanan
Semua versi: kode dan test di repository privat instansi, branch dan PR, fixture sintetis, review perubahan, migrasi aman, backup terenkripsi, MFA admin, HTTPS, rate limit, audit, retensi, pemulihan, aksesibilitas, uji lintas peran. Tidak deploy atau menggunakan data asli tanpa persetujuan. 157 kode wilayah tersedia sebagai referensi yang dapat dikoreksi; konfirmasi Pemkab tetap diperlukan. Google Maps API key dibatasi origin dan kuota; GeoJSON resmi perlu diimpor. Prioritas saat ini runtime Laravel/MySQL dan tes akses, baru fitur berikutnya. Tidak mengklaim siap produksi hanya berdasarkan lint PHP.

## Target usulan Innovation Performance Center
12/12 kecamatan dan 157/157 desa/kelurahan berpartisipasi, 0 duplikasi identitas, kelengkapan data >=95%, waktu rekap turun >=80%, 28/28 indikator memiliki evidence relevan, 100% Poskamling dari inventaris terverifikasi terpetakan, kepuasan >=85%, penggunaan kertas turun >=75%. Definisi dan baseline harus ditetapkan sebelum pengukuran. Tidak ada nilai realisasi yang diasumsikan.

## Branding
Satu Data, Satu Sistem, Satu Komando — Satlinmas Profesional, Responsif dan Adaptif. Logo resmi, maskot yang disetujui, serta aset berizin dimasukkan setelah tersedia. Nama Ultimate merupakan nama roadmap, bukan pengganti nama resmi inovasi.

# v3.0.10 RC11 — gerbang staging; belum siap produksi. Baca docs/UPDATE-v3.0.10-rc11.md.

# v3.0.9 RC10 — persiapan integrasi dan cleanup ekspor; belum siap produksi.

# v3.0.6 RC7 — backup offline: baca docs/UPDATE-v3.0.6-rc7.md; belum siap produksi.

# v3.0.5 RC6 — baca docs/UPDATE-v3.0.5-rc6.md; belum siap produksi.

# Pembaruan v3.0.2 RC3 — baca docs/UPDATE-v3.0.2-rc3.md; status belum siap produksi.

# SI-LISDA Ultimate v3.0.1 RC2

Baseline terbaru. Baca `docs/UPDATE-v3.0.1-rc2.md` untuk persyaratan bukti dukung wajib, migrasi dan gerbang rilis. Instruksi versi ini mengesampingkan uraian status versi lama.

**Pembaruan v1.2.0: master 157 kode tersedia dan fitur edit admin aktif. Ketentuan terbaru dalam docs/UPDATE-v1.2.0.md mengesampingkan bagian lama yang bertentangan.**

# SI-LISDA: aturan pengembangan Codex
- Baseline baru Laravel 13, PHP 8.3+, MySQL/MariaDB, Blade dan CSS lokal. Jangan gabungkan ke repository lain tanpa pemeriksaan.
- Inspeksi composer.lock, jalankan test, migrasi hanya database uji/staging, gunakan data sintetis. Jangan commit .env, APP_KEY, data anggota atau evidence.
- RBAC deny-by-default dan pembatasan wilayah harus dites pada setiap operasi, termasuk request langsung, unduh, ekspor, KTA. Audit perubahan dan akses sensitif.
- Pertahankan master IPM 2026 dari dokumen halaman 18–19; simulasi internal tidak boleh disebut skor resmi. Validasi bobot 0,204 vs 0,024 dan rubrik resmi sebelum mengaktifkan formula. Tidak ada integrasi SIM LINMAS atau 112 tanpa izin.
- Jangan menandai produksi siap sampai UAT, backup/restore, review keamanan, persetujuan instansi dan checklist docs/RELEASE.md lulus.
- Prioritas lanjutan: master resmi 12 kecamatan; impor anggota dengan validasi dan audit; GIS dengan batas resmi; KTA sesuai desain resmi (foto, logo, pengesahan); laporan Excel/PDF native; pemetaan evidence dari modul operasional; revisi struktur data generik menjadi domain lebih rinci sesuai kebutuhan; MFA, retensi, scanner berkas, pemulihan akun, uji beban dan backup otomatis. Kerjakan dalam branch dan PR. Jangan deploy langsung.

## Ketentuan wajib v1.1.0
Baca docs/UPDATE-v1.1.0.md. Pertahankan satu NIK satu identitas KTA (indeks unik global), validasi master 12 kecamatan 157 desa/kelurahan snapshot, menu 112 mandiri, tiga layer peta Hybrid dengan batas resmi; jangan mengarang kode/koordinat, klaim dispatch 112, atau mengaktifkan formula IPM resmi belum valid.


## Master Plan yang disetujui
Baca docs/MASTER-PLAN-ULTIMATE.md dan docs/UPDATE-v1.3.0.md; kerjakan backlog sesuai gerbang rilis. Jangan klaim fitur selesai tanpa pengujian nyata.

## v2.0.0 Preview
Baca docs/UPDATE-v2.0.0-preview.md. Prioritas berikutnya verifikasi runtime, selesaikan checklist menuju v3.0.0. Jangan aktifkan portal publik secara default, jangan cache data pribadi, jangan mengklaim asisten aturan sebagai AI generatif atau simulasi sebagai skor IPM/IKS resmi.


## Ketentuan wajib v3.0.1 RC2
Setiap register operasional wajib memiliki lampiran privat foto/PDF (kecuali aduan awal/darurat awal; bukti wajib pada verifikasi/penutupan). Penutupan penugasan, pengajuan IKS dan pengukuran inovasi juga wajib evidence. Pertahankan akses wilayah, integritas dan audit. Baca docs/UPDATE-v3.0.1-rc2.md. Jangan menganggap bukti yang belum diperiksa sah.

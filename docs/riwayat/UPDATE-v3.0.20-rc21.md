# RC21 — Proxy trust hardening
29 Desember 2026. Baseline RC20. Advisori GHSA-mgcq-m6gm-6rf9 (9 Desember) memperbaiki X-Forwarded-Prefix pada Laravel 13.46.0. Minimum baru ^13.46, bukan jaminan bebas kerentanan.
https://github.com/laravel/framework/security/advisories/GHSA-mgcq-m6gm-6rf9
Default koneksi langsung: daftar proxy kosong, header host/prefix tidak dipercaya. Verifikasi perilaku framework aktual sebelum rilis. Untuk reverse proxy, admin harus menentukan IP/CIDR spesifik, membatasi akses origin, menimpa header forwarded di edge, dan membatasi Host pada domain resmi. Jangan gunakan wildcard. Uji HTTPS, IP audit, URL reset dan KTA signed URL dari klien langsung serta proxy sah. Jangan gunakan IP sebagai identitas pengguna.
Tidak ada perubahan data, wilayah, IPM atau skema. Composer lock final, audit, runtime dan UAT masih diperlukan. Konfigurasi bootstrap harus direview untuk topologi aktual; default ini tidak mendukung terminasi TLS di proxy tanpa penyesuaian.

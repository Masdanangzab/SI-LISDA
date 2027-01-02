# Integrasi WhatsApp

Memakai **WhatsApp Business Platform (Cloud API)** resmi dari Meta.

**Status uji:** seluruh alur diuji otomatis dengan layanan tiruan. Pengujian dengan akun Meta dan nomor sungguhan **BELUM DIUJI** karena kredensial belum ada.

## Cara anggota melapor

1. Ketik `LAPOR`, atau langsung `LAPOR PATROLI uraian singkat`.
2. Bot menanyakan yang belum ada: jenis, uraian, waktu, jumlah personel, foto, lokasi.
3. Anggota memeriksa ringkasan lalu menyetujui.
4. Bot memberi nomor laporan `SL-2027-000001`. Laporan masuk antrean verifikasi yang sama dengan web.

Perintah lain: `STATUS SL-2027-000001`, `BATAL`, `BANTUAN`. Foto atau lokasi yang dikirim lebih awal tetap dipakai. Draf berakhir setelah 60 menit tanpa pesan.

Hanya nomor milik anggota aktif yang diterima. Nomor didaftarkan operator di data anggota. Pesan berisi 16 angka beruntun ditolak dan isinya dihapus agar NIK tidak tersimpan. Pin lokasi dapat dipilih manual, sehingga tidak membuktikan kehadiran.

## Mengaktifkan

Pemasangan memerlukan akun Meta Business instansi, nomor resmi, dan mungkin biaya percakapan. Minta persetujuan instansi dahulu.

1. Buat aplikasi jenis *Business* di developers.facebook.com, lalu tambahkan WhatsApp.
2. Daftarkan nomor resmi dan selesaikan verifikasi bisnis.
3. Buat *System User* dengan izin `whatsapp_business_messaging` dan token permanen.
4. Isi `.env` di server:
   ```
   WHATSAPP_BUSINESS_ACCOUNT_ID=
   WHATSAPP_PHONE_NUMBER_ID=
   WHATSAPP_ACCESS_TOKEN=
   WHATSAPP_APP_SECRET=
   WHATSAPP_VERIFY_TOKEN=      # teks acak buatan sendiri
   WHATSAPP_ENABLED=true
   ```
5. Jalankan `php artisan config:cache` dan mulai ulang pekerja antrean.
6. Di Meta, isi *Callback URL* `https://<alamat>/api/whatsapp/webhook` dan *Verify token* yang sama, lalu langganan `messages`.
7. Untuk pemberitahuan hasil verifikasi di luar jendela 24 jam, ajukan templat ke Meta dan isi `WHATSAPP_STATUS_TEMPLATE`.

Periksa versi Graph API yang masih didukung Meta saat pemasangan; bawaannya `v23.0`.

## Keamanan dan keandalan

| Risiko | Penanganan |
|---|---|
| Permintaan palsu | HMAC SHA-256 atas isi mentah; tanda tangan salah dijawab 401 |
| Nomor bisnis lain | `phone_number_id` dan akun dicocokkan |
| Webhook berulang | ID pesan unik di basis data; tidak ada laporan ganda |
| Kebanjiran pesan | Batas per alamat dan per pengirim |
| Foto gagal diunduh | Diulang otomatis, dapat diproses ulang dari *Pengaturan aplikasi > WhatsApp* |
| Token bocor ke host lain | Token hanya dikirim ke host Meta melalui HTTPS |
| Isi pesan | Terenkripsi, dihapus setelah 30 hari |

## Uji coba sebelum dipakai

Gunakan nomor uji dari Meta dan data sintetis: laporan lengkap, foto sebelum jenis, lokasi di luar batas, nomor tidak dikenal, pesan ganda, koneksi putus, serta pemulihan foto gagal. Catat hasilnya di [UAT_CHECKLIST](UAT_CHECKLIST.md).

# Panduan administrator

## Akun

*Administrasi > Wilayah dan akun*. Pilih peran dan wilayah; kecamatan untuk admin kecamatan, desa untuk admin desa dan kepala pelaksana. Akun anggota dibuat dari profil anggota.

- Pegawai pindah atau berhenti: nonaktifkan akun, jangan dihapus. Token API ikut berhenti.
- Lupa kata sandi atau ponsel MFA hilang: *Atur ulang akses*. Pastikan identitas pemohon dahulu. Pengguna wajib mengganti kata sandi saat masuk.
- Hanya ada satu akun Super Administrator. Simpan akses cadangannya sesuai SOP.

## Wilayah

Master berisi 12 kecamatan dan 157 desa/kelurahan dari paket awal. Cocokkan dengan keputusan terbaru sebelum menjadi pembagi laporan. Koreksi kode tercatat; batas peta perlu diimpor ulang setelahnya.

## KTA

*Satlinmas > KTA digital*. Pilih anggota dan masa berlaku, terbitkan, lalu cetak PDF. Menerbitkan ulang otomatis mencabut kartu lama. Kartu hilang: cabut dengan alasan. QR membuka halaman status tanpa nama atau NIK. Desain resmi dan tanda tangan pejabat belum ada karena menunggu pengesahan.

## Aduan masyarakat

Aktif bila `SILISDA_PUBLIC_INTAKE=true`. Di *Moderasi aduan publik*, baca aduan, tulis ringkasan tanpa identitas, tentukan prioritas, lalu terima atau tolak. Aduan yang diterima masih harus diverifikasi petugas.

## WhatsApp

*Administrasi > WhatsApp* menampilkan kelengkapan konfigurasi, jumlah pesan, dan kegagalan. Tekan proses ulang pada foto atau pesan yang gagal. Cara mengaktifkan: [WHATSAPP_INTEGRATION](WHATSAPP_INTEGRATION.md).

## Indeks keaktifan dan IPM

- Bobot indeks diusulkan admin atau kabupaten, lalu disetujui pimpinan (atau administrator bila pengusulnya kabupaten). Pengusul tidak dapat menyetujui usulannya sendiri. Jumlah bobot harus 100. Penilaian lama tetap memakai bobot versinya.
- IPM dibuka per tahun (menu IPM Satlinmas, **Buka tahun lain**). Instrumen bawaan berisi 28 indikator; bobot, indikator, dan target tahun itu dapat diubah lewat **Atur bobot dan target** selama laporannya masih draf. Tahun baru menyalin instrumen dan skala tahun terakhir. Aplikasi menghitung **simulasi kesiapan bukti**. Setelah jumlah skala Likert (k) dan dokumen dasarnya diisi serta 28 nilai lengkap, aplikasi juga menampilkan **perkiraan IPM** menurut rumus paparan Kemendagri. Perkiraan ini bukan nilai resmi.

## Token API

Beri cakupan sekecil mungkin dan masa berlaku pendek. Salin token saat dibuat; tidak dapat dilihat lagi.

## Tugas rutin

| Waktu | Tugas |
|---|---|
| Harian | Periksa *Peringatan dini*, moderasi aduan, kegagalan WhatsApp |
| Mingguan | Tinjau log audit, terutama `nik_viewed`, `login_failed`, dan ekspor |
| Bulanan | Tinjau akun aktif dan token, jalankan `silisda:audit-evidence`, uji satu pemulihan cadangan |
| Tahunan | Tetapkan sasaran kinerja, tinjau bukti lewat masa simpan |

## Gangguan umum

| Gejala | Periksa |
|---|---|
| WhatsApp tidak membalas | Layanan antrean, `WHATSAPP_ENABLED`, daftar kegagalan |
| Peringatan dini tidak berubah | Cron `schedule:run` |
| Peta tanpa gambar jalan | Akses ke host ubin, kebijakan penyedia |
| Unggahan gagal | `upload_max_filesize`, `post_max_size`, `client_max_body_size` |
| Galat 500 | `storage/logs/`, izin tulis `storage` |

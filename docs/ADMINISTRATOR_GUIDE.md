# Panduan administrator

## Akun

*Pengaturan aplikasi > Wilayah dan akun*. Pilih peran dan wilayah; kecamatan untuk admin kecamatan, desa untuk admin desa, kepala pelaksana, dan operator Posyandu. Akun anggota dibuat dari profil anggota.

- Pegawai pindah atau berhenti: nonaktifkan akun, jangan dihapus. Token API ikut berhenti.
- Lupa kata sandi atau ponsel MFA hilang: *Atur ulang akses*. Pastikan identitas pemohon dahulu. Pengguna wajib mengganti kata sandi saat masuk.
- Hanya ada satu akun Super Administrator. Simpan akses cadangannya sesuai SOP.

### Akun semua wilayah sekaligus

*Wilayah dan akun > Akun wilayah sekaligus* membuat satu akun untuk setiap kecamatan atau desa, atau satu akun Posyandu untuk setiap desa, bagi wilayah yang belum memilikinya, lalu mengunduh daftarnya. Kata sandi awal hanya ada pada berkas itu. Bagikan tiap baris kepada operatornya saja, lalu hapus berkasnya. Jangan mengirim seluruh berkas ke grup. Setiap operator wajib mengganti kata sandi saat pertama masuk.

## Wilayah

Master berisi 12 kecamatan dan 157 desa/kelurahan dari paket awal. Cocokkan dengan keputusan terbaru sebelum menjadi pembagi laporan. Koreksi kode tercatat; batas peta perlu diimpor ulang setelahnya.

## KTA

*e-KTA Satlinmas*. Pilih anggota dan masa berlaku, terbitkan, lalu cetak PDF dalam ukuran kartu atau A4. PDF memuat NIK lengkap, jadi perlakukan sebagai dokumen rahasia. Menerbitkan ulang otomatis mencabut kartu lama. Kartu hilang: cabut dengan alasan. QR membuka halaman status tanpa nama atau NIK. Desain resmi dan tanda tangan pejabat belum ada karena menunggu pengesahan.

## Aduan masyarakat

Aktif bila `SILISDA_PUBLIC_INTAKE=true`. Di *Moderasi aduan publik*, baca aduan, tulis ringkasan tanpa identitas, tentukan prioritas, lalu terima atau tolak. Aduan yang diterima masih harus diverifikasi petugas.

## WhatsApp

*Pengaturan aplikasi > WhatsApp* menampilkan kelengkapan konfigurasi, jumlah pesan, dan kegagalan. Tekan proses ulang pada foto atau pesan yang gagal. Cara mengaktifkan: [WHATSAPP_INTEGRATION](WHATSAPP_INTEGRATION.md).

## Indeks keaktifan dan IPM

- Bobot indeks diusulkan admin atau kabupaten, lalu disetujui pimpinan (atau administrator bila pengusulnya kabupaten). Pengusul tidak dapat menyetujui usulannya sendiri. Jumlah bobot harus 100. Penilaian lama tetap memakai bobot versinya.
- Instrumen IPM bawaan berisi 28 indikator; bobot, indikator, dan target dapat diubah lewat **Atur bobot dan target** selama penilaiannya masih draf. Setelah tahun berganti, tombol **Mulai penilaian baru** muncul; instrumen dan skala disalin, penilaian lama masuk arsip. Aplikasi menghitung **simulasi kesiapan bukti**. Setelah jumlah skala Likert (k) dan dokumen dasarnya diisi serta 28 nilai lengkap, aplikasi juga menampilkan **perkiraan IPM** menurut rumus paparan Kemendagri. Perkiraan ini bukan nilai resmi.

## Penertiban Perda

Petugas desa dan kecamatan mencatat temuan. Admin dan kabupaten melanjutkan tahap satu per satu, mengunduh draf surat, dan menutup kasus. Tahap tidak dapat dilompati dan kasus yang ditutup tidak dapat dibuka kembali. Tenggat diusulkan menurut Permendagri 16 Tahun 2023 dan dapat diubah; hari libur nasional belum dihitung. Nama pihak terenkripsi dan hanya terlihat oleh petugas pelaksana.

## Posyandu 6 SPM Bidang Trantibumlinmas

1. Buat akun Posyandu di *Akun wilayah sekaligus*. Satu desa satu akun; akun ini hanya membuka menu Posyandu.
2. Daftarkan kader di *Data kader*, satu per satu atau lewat *Impor Excel*. NIK tidak diminta.
3. Laporan yang dikirim akun Posyandu diperiksa oleh operator desa, kecamatan, kabupaten, atau verifikator.
4. *Rekap bulanan* hanya menghitung laporan terverifikasi. Satu pelatihan yang diikuti kader beberapa desa dihitung pada setiap desa itu, tetapi sekali pada jumlah kabupaten.

Pengingat bulanan memerlukan cron server.

## Edukasi warga

*Penertiban dan edukasi > Edukasi warga*. Materi draf tidak terlihat masyarakat. Periksa isinya, pilih *Terbitkan untuk masyarakat*, lalu simpan.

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

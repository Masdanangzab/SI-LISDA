# Catatan perubahan

## 3.0.0-rc.32 (2 Januari 2027)

### Berubah
- Kop surat mengikuti berkas Word resmi Satuan Polisi Pamong Praja dan Pemadam Kebakaran (versi 06.02.2026): lambang, susunan baris, alamat, laman, email, dan garis. Berlaku untuk PDF rekap, rekap Posyandu, laporan, laporan kegiatan, surat tugas, jadwal piket, dan surat penertiban, serta Excel rekap.
- Isi kop disimpan di satu tempat, `config/silisda.php` bagian `kop`. Lambangnya `resources/brand/kop-lambang.png`.
- Excel rekap dicetak mendatar selebar satu halaman.

## 3.0.0-rc.31 (2 Januari 2027)

### Berubah
- Menu diringkas tanpa menghapus halaman. Administrator melihat 19 menu utama, sebelumnya 56. Halaman sejenis menjadi tab di dalam menu utamanya.
- Beranda menampilkan *Yang perlu dikerjakan*: laporan yang harus diperiksa atau diperbaiki, aduan terbuka, usulan data, anggota tanpa foto, dan anggota tanpa e-KTA.
- Formulir laporan menampilkan isian wajib lebih dulu. Isian lain ada di *Isian tambahan*. Judul boleh dikosongkan dan akan disusun dari jenis, wilayah, dan tanggal. Akun satu desa tidak perlu memilih wilayah.
- Pemeriksaan laporan cukup dengan tombol *Setujui*, *Minta perbaikan*, atau *Tolak*, lalu laporan berikutnya langsung terbuka. Catatan tetap wajib jika laporan dikembalikan atau ditolak.

### Ditambahkan
- *Buat laporan*: memilih jenis laporan dengan bahasa sehari-hari.
- Pencarian menu dan halaman *Semua menu*.
- *Buat laporan serupa* untuk menyalin isian laporan lama tanpa buktinya.
- Saringan anggota yang belum memiliki foto.

## 3.0.0-rc.30 (2 Januari 2027)

### Ditambahkan
- e-KTA Satlinmas dengan format, warna, dan tampilan sesuai contoh dari pengguna: sisi depan dan belakang, ukuran 85 x 55 mm. Tampil di menu *e-KTA Satlinmas*, profil anggota, dan portal anggota. PDF tersedia dalam ukuran kartu (depan dan belakang) atau kertas A4 berisi lima kartu.
- Kop rekap Excel beserta lambang Kabupaten Tanah Bumbu.

### Berubah
- Nomor registrasi anggota mengikuti susunan Permendagri 11/2023: kode wilayah Kemendagri sampai desa/kelurahan, tahun pendaftaran, lalu nomor urut per desa/kelurahan. Contoh: `63.10.11.2003.2027.0001`. Nomor urut terus berlanjut setelah tahun berganti dan tidak dipakai ulang. Anggota yang sudah ada dinomori ulang otomatis menurut urutan pendaftaran.
- Anggota yang pindah desa/kelurahan mendapat nomor baru. Nomor lamanya tercatat pada riwayat dan kartu lamanya dicabut.
- Kop semua PDF memakai lambang Kabupaten Tanah Bumbu, menggantikan logo aplikasi.
- NIK tertulis lengkap pada PDF e-KTA dan tetap disamarkan di layar. QR tidak memuat nama maupun NIK.

## 3.0.0-rc.29 (1 Januari 2027)

### Ditambahkan
- `ops/pasang.sh` untuk memasang dan memperbarui aplikasi pada hosting yang terhubung ke GitHub, beserta panduannya.

### Diperbaiki
- Peta kosong bila saringan tahun dikosongkan. Sekarang semua laporan tampil.
- Alamat dengan nomor yang terlalu panjang menimbulkan galat 500. Sekarang menjawab 404.

## 3.0.0-rc.28 (1 Januari 2027)

### Ditambahkan
- Pilihan *Bulan* dan *Tahun* yang seragam pada dashboard, semua daftar laporan, peta, rekap, penertiban, capaian layanan, jadwal, penugasan, pemerataan pelatihan, indeks keaktifan, kualitas data, calon bukti IPM, log audit, dan portal anggota. Daftar tahun dimulai dari data tertua sampai lima tahun ke depan dan bertambah sendiri.
- Pilihan tahun pada Pusat bukti, Sasaran kinerja, dan Hasil survei.
- Ekspor CSV mengikuti saringan yang sedang dipakai.

### Diperbaiki
- Pada MySQL dan MariaDB, aplikasi tidak lagi berhenti menyimpan data setelah 19 Januari 2038. Kolom waktu diubah menjadi `DATETIME` dan `BIGINT` tanpa mengubah isinya.

## 3.0.0-rc.27 (1 Januari 2027)

### Ditambahkan
- Menu *Posyandu 6 SPM Bidang Trantibumlinmas*, menggantikan *Dukungan Posyandu*: laporan kegiatan kader, pengembangan kapasitas kader, rekap bulanan (PDF dan Excel empat lembar), data kader, dan daftar Posyandu. Catatan lama tetap ada.
- Impor kader dari Excel dan pengingat otomatis: mulai tanggal 25 untuk bulan berjalan, tanggal 3 sampai 7 untuk bulan lalu.
- Peran *Operator Posyandu Desa/Kelurahan*: satu akun tiap desa, hanya membuka menu Posyandu. Dibuat lewat *Akun wilayah sekaligus*.
- *Data saya* pada portal anggota: usulan perubahan nomor WhatsApp, alamat, pendidikan, dan pekerjaan, berlaku setelah disetujui operator (*Satlinmas > Usulan perubahan data*).
- *Operasional > Kelompok rentan* (jumlah per desa, tanpa nama) dengan rekapnya, dan *Pemilu, Pilkada, Pilkades*.
- Pesan kesalahan isian dalam bahasa Indonesia; sebelumnya sebagian tampil dalam bahasa Inggris.

### Diubah
- Tugas terjadwal tetap berjalan pada hosting yang hanya mengizinkan cron tiap 6 menit.
- Laporan kegiatan kader baru wajib memilih jenis layanan dan paling sedikit satu kader.
- Jenis laporan *Dukungan Posyandu* di portal dan WhatsApp menjadi *Kegiatan Posyandu 6 SPM*.

## 3.0.0-rc.26 (1 Januari 2027)

### Ditambahkan
- Halaman depan publik di `/` dengan gambar petugas, layanan, dan materi edukasi. Petugas yang sudah masuk langsung ke dashboard.
- *Trantibum > Penertiban Perda*: temuan, surat pernyataan, tiga surat peringatan, dan penertiban berurutan dengan tenggat menurut lampiran Permendagri 16 Tahun 2023, draf surat PDF, bukti, serta tanda lewat tenggat.
- *Trantibum > Capaian layanan*: laporan ditangani dan selesai, waktu tanggap dan selesai, hasil penertiban, dan warga terlayani per kecamatan.
- *Trantibum > Edukasi warga*: materi publik dengan draf dan penerbitan. Enam draf awal disertakan.
- *Administrasi > Wilayah dan akun > Akun wilayah sekaligus*: akun operator untuk semua desa, kelurahan, dan kecamatan dalam satu langkah.
- *Administrasi > Kesiapan peluncuran*: pemeriksaan langsung atas pengaturan server.

### Diubah
- IPM tidak lagi menampilkan tahun. Alamat menjadi `/ipm/{nomor penilaian}`; penilaian lama ada pada *Perbandingan penilaian*.
- Slogan dihapus dari semua halaman, PDF, dan berkas aplikasi.
- Batas percobaan masuk per alamat IP menjadi 100 per menit karena satu kantor sering berbagi alamat. Batas 5 per menit untuk tiap email tetap berlaku.

### Dihapus
- `silisda-hero.svg`, digantikan gambar dari pengguna yang latarnya sudah dihapus.

## 3.0.0-rc.25 (1 Januari 2027)

### Diubah
- Nama aplikasi menjadi SI-LISDA, Sistem Informasi Linmas Satu Data, dengan slogan Tanah Bumbu BerAKSI dan kredit Dev App - Masdan. Slogan dan kredit diatur di `config/silisda.php`.
- Tampilan dirombak: putih, biru muda, biru langit, dan abu-abu. Semua warna berasal dari token di awal `public/silisda.css`.
- Halaman masuk baru, dashboard baru, menu bawah di ponsel, tabel menjadi kartu di layar sempit, PDF dan KTA dengan warna yang sama.
- Mode gelap hanya aktif bila dipilih pengguna.
- Tanggal tampil sebagai 1 Jan 2027.
- Alamat IPM menjadi `/ipm/{tahun}`; `/ipm` membuka tahun berjalan atau tahun terakhir.

### Ditambahkan
- Logo, ikon, dan ilustrasi SI-LISDA. Pembuatnya `resources/brand/buat-merek.py`. Ini logo aplikasi, bukan lambang Pemkab atau Satlinmas.
- IPM untuk setiap tahun: buka tahun baru, ubah bobot, indikator, dan target tahun itu, serta bandingkan antartahun. Perubahan satu tahun tidak mengubah tahun lain.

### Dihapus
- `resources/views/silisda/home.blade.php`, tampilan lama yang tidak dipakai rute mana pun.

## 3.0.0-rc.24 (1 Januari 2027)

### Ditambahkan
- Paket localhost Windows: `BUKA-SI-LISDA.bat` menyiapkan SQLite, akun, dan data contoh, lalu membuka peramban.
- Paket hosting dan panduan [HOSTING](HOSTING.md); `.htaccess` di akar proyek mengalihkan semua permintaan ke `public/`.
- Persediaan sarana per desa dari catatan, distribusi, dan mutasi antardesa.
- Nilai awal dan akhir peserta pelatihan beserta rata-ratanya.
- Survei kepuasan internal per triwulan; hasil tampil setelah 5 responden dan tanpa nama.
- Halaman galat berbahasa Indonesia.
- Perkiraan IPM menurut rumus dan bobot paparan Kemendagri. Bobot Pemberdayaan memakai 0,204 karena 0,024 di halaman lain tidak membuat jumlah bobot 1,000. Nilai k harus diisi dari petunjuk resmi.

### Diperbaiki
- Nomor telepon anggota dari RC22 tidak dikenali WhatsApp sampai datanya disimpan ulang.
- Unduhan Excel gagal dengan kode 500 di Windows.

## 3.0.0-rc.23 (1 Januari 2027)

Dasar: RC22 + WA01 + WA02. Seluruh menu RC22 dipertahankan.

### Ditambahkan
- Aplikasi Laravel lengkap dengan `composer.lock`; tidak lagi berupa overlay dan penginstal.
- Pelaporan WhatsApp, portal anggota, laporan luring, API v1, notifikasi.
- Peta interaktif, ruang kendali, rekap PDF dan Excel, sasaran kinerja.
- Profil anggota, impor Excel, KTA bernomor, organisasi, jadwal, surat tugas, daftar Posyandu, pemerataan pelatihan.
- Peran verifikator, kepala pelaksana, pimpinan, auditor, dan anggota. Verifikasi dua langkah. Wajib ganti kata sandi awal.
- Tampilan baru: bilah sisi, mode gelap, jejak navigasi, tampilan ponsel.
- Data contoh sintetis, 74 tes, GitHub Actions.

### Diperbaiki
- Galat 500 pada semua halaman setelah login karena direktif Blade menempel.
- Kueri ambigu pada peta persebaran dan pemerataan pelatihan.
- Koordinat poskamling yang tersimpan di kolom utama terhitung kosong pada kualitas data dan peta tematik.
- Status aduan menunggu kini dibaca dari status verifikasi, bukan salinan di rincian.
- Batas laju antarfitur saling menghabiskan jatah, sehingga unduhan rekap ditolak setelah membuka peta.
- Usulan bobot indeks tidak pernah dapat disetujui karena hanya ada satu administrator.

- Alamat `127.0.0.1` dari `php artisan serve` ditolak dengan kode 400 pada pemasangan baru.

### Diubah
- Kegiatan wajib memiliki koordinat.
- Mengubah laporan mengembalikannya ke antrean verifikasi.
- Aduan hanya diverifikasi melalui halaman laporan.
- Penugasan dapat dibatalkan saat masih draf.

### Keamanan
- Rute penyimpanan bawaan Laravel dimatikan, EXIF foto dihapus, CSP memakai nonce.

Riwayat sebelumnya: `docs/riwayat/`.

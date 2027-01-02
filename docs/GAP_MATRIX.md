# Matriks kesenjangan: proposal terhadap implementasi

Keadaan 2 Januari 2027, versi 3.0.0-rc.32.

- **Selesai, diuji**: ada di aplikasi dan dijalankan oleh tes otomatis atau uji peramban dengan data sintetis.
- **Sebagian**: bagian yang kurang disebut di kolom terakhir.
- **Terhambat**: menunggu pihak luar.

Semua modul masih memerlukan UAT oleh pengguna sebenarnya.

| No | Modul proposal | RC22 | Sekarang | Status | Yang belum |
|---|---|---|---|---|---|
| 1 | Dashboard eksekutif | Halaman galat 500 | Ringkasan, tren 12 bulan, saringan, antrean tertunda | Selesai, diuji | |
| 2 | Anggota dan KTA | Data dasar, kartu draf | Foto, riwayat, mutasi, impor dan ekspor Excel, e-KTA sesuai contoh pengguna dengan nomor registrasi Permendagri 11/2023, cetak, pencabutan, QR status | Selesai, menunggu pengesahan | Pengesahan e-KTA oleh instansi |
| 3 | Kegiatan | Register web | Laporan dari semua kanal, peserta, bukti, revisi | Selesai, diuji | |
| 4 | Poskamling | Register, GeoJSON | Koordinat, peta, kondisi, jadwal ronda, laporan kondisi terkait | Selesai, diuji | |
| 5 | Posyandu 6 SPM Bidang Trantibumlinmas | Register | Kader per desa, laporan kegiatan, pengembangan kapasitas, rekap bulanan, impor, pengingat, akun khusus tiap desa | Selesai, diuji | Format laporan resmi dinas |
| 6 | IPM Satlinmas | 28 indikator | Penilaian tanpa label tahun dengan arsip, bobot dan target yang dapat diubah; calon bukti dari laporan; perkiraan menurut rumus dan bobot paparan Kemendagri | Sebagian | Skala Likert (k) dan rubrik resmi; pengesahan nilai |
| 7 | Peningkatan kapasitas | Register | Peserta, sertifikat, peta pemerataan pelatihan | Selesai, diuji | |
| 8 | Sarana prasarana | Register | Kategori, kondisi, laporan kerusakan terkait, distribusi, mutasi antardesa, persediaan per desa | Selesai, diuji | |
| 9 | Organisasi dan regu | Regu dasar | Struktur, pejabat, riwayat jabatan, regu | Selesai, diuji | |
| 10 | Penugasan dan absensi | Dasar | Surat tugas PDF, absensi mandiri, bukti penutupan, jadwal piket | Selesai, diuji | |
| 11 | Pusat bukti | Unggah | SHA-256, pemeriksaan, pemusnahan beralasan, tinjauan retensi | Selesai, diuji | Pemindaian antivirus |
| 12 | Command Center (Ruang kendali) | Tabel | Ruang kendali layar penuh, diperbarui otomatis | Selesai, diuji | |
| 13 | GIS | Google Maps saja | Peta interaktif, klaster, peta panas, saringan, peringatan luar batas | Terhambat | GeoJSON batas resmi; uji gambar peta dasar |
| 14 | Peringatan dini | Snapshot | Ditambah notifikasi laporan prioritas tinggi | Selesai, diuji | |
| 15 | Kedaruratan 112 | Register internal | Status penanganan, prioritas, tindak lanjut | Selesai, diuji | Integrasi 112 resmi: perlu otorisasi |
| 16 | Pengaduan masyarakat | Teks | Foto, lokasi, kode pelacakan, moderasi, kontak terenkripsi | Selesai, diuji | SOP sebelum dibuka; bawaan mati |
| 17 | IKS internal | Rubrik tetap | Bobot dapat diusulkan dan disetujui orang lain | Selesai, diuji | Pengesahan bobot oleh instansi |
| 18 | PWA | Cache statis | Laporan luring dengan foto, sinkronisasi otomatis, tanpa duplikasi | Selesai, diuji | Uji pada ponsel sungguhan |
| 19 | AI pendukung | Opsional | Dipertahankan; hanya agregat; asisten berbasis aturan | Terhambat | Uji penyedia: perlu kunci, biaya, dan persetujuan |
| 20 | Pelaporan dan inovasi | CSV | PDF dan Excel, harian sampai tahunan, sasaran kinerja, survei kepuasan internal per triwulan | Selesai, diuji | |

## Tambahan di luar proposal

| Fitur | Status | Yang belum |
|---|---|---|
| Halaman depan publik dan edukasi warga | Selesai, diuji | Pemeriksaan isi materi oleh dinas |
| Penertiban Perda dan Perkada | Selesai, diuji | Penyesuaian dengan Perda dan SOP Tanah Bumbu; hari libur nasional |
| Capaian layanan Trantibum | Selesai, diuji | Rumus SPM resmi |
| Akun wilayah sekaligus dan kesiapan peluncuran | Selesai, diuji | |
| Diadopsi dari SIM Linmas Kemendagri: kelompok rentan, laporan pemilihan, pembaruan data mandiri | Selesai, diuji | Modul belajar dengan penilaian: perlu bahan resmi. Tidak tersambung ke SIM Linmas: perlu izin Kemendagri |

## Smart Reporting (proposal 4.1 sampai 4.3)

| Ketentuan | Status |
|---|---|
| Alur LAPOR, jenis, uraian, foto, lokasi, konfirmasi, nomor | Selesai, diuji dengan Meta tiruan |
| Satu basis data dan validasi yang sama dengan web | Selesai, diuji |
| Pesan ganda tidak membuat laporan ganda | Selesai, diuji |
| Foto gagal ditandai dan dapat dipulihkan | Selesai, diuji |
| Uji dengan nomor resmi | Terhambat: akun Meta dan nomor instansi |
| Target 95% laporan berkoordinat sah | Belum dapat diukur sebelum pilot |

## Ketentuan proposal yang bertentangan

| Pertentangan | Yang diterapkan |
|---|---|
| 4.1 menyebut operator wilayah memeriksa laporan; 5.1 menyebut verifikator | Keduanya boleh, tetapi tidak seorang pun boleh memeriksa laporan buatannya sendiri |
| 4.1 mewajibkan bukti dan lokasi pada setiap laporan; 5.2 mengecualikan aduan dan darurat awal | Pengecualian berlaku; bukti wajib sebelum verifikasi atau penutupan |

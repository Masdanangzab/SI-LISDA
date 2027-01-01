<?php
return [
    // Instrumen bawaan. Tiap penilaian menyimpan salinannya sendiri dan dapat diubah dari menu IPM.
    'versi' => 'Kemendagri v1.0',
    'sumber' => 'Pemutakhiran dan Pengisian IPM Satlinmas, Kemendagri, hlm. 18–19',
    'formula_tervalidasi' => false,
    'target_ikp' => [2025 => 75, 2026 => 77.5, 2027 => 80, 2028 => 82.5, 2029 => 85],
    // Bobot disimpan dalam satuan per seribu agar presisi sesuai dokumen.
    'kelompok' => [
        'A' => ['dimensi' => 'Manajemen Strategi', 'nama' => 'Pelaksanaan Fungsi Satlinmas', 'bobot' => 96, 'halaman' => 18, 'indikator' => [
            'A1' => [128, 'Adanya program-kegiatan pemetaan daerah (kecamatan/desa/kelurahan) yang rawan gangguan Trantibumlinmas'],
            'A2' => [125, 'Adanya program-kegiatan pelibatan Satlinmas dalam deteksi dini gangguan Trantibumlinmas di Kab./Kota'],
            'A3' => [124, 'Adanya program-kegiatan pelibatan Satlinmas dalam cegah dini gangguan Trantibumlinmas di Kab./Kota'],
            'A4' => [124, 'Adanya program-kegiatan pelibatan Satlinmas dalam patroli/pengawalan/pengamanan dari gangguan Trantibumlinmas'],
            'A5' => [127, 'Adanya program-kegiatan pelibatan Satlinmas dalam penyuluhan dan/atau pembinaan masyarakat untuk mencegah terjadinya gangguan Trantibumlinmas'],
            'A6' => [124, 'Adanya data yang menunjukkan keterlibatan anggota Satlinmas dalam setiap kejadian gangguan Trantibumlinmas di Kab./Kota'],
            'A7' => [125, 'Adanya program peningkatan kualitas layanan Satlinmas yang disesuaikan dengan kearifan lokal setempat'],
            'A8' => [124, 'Adanya program unggulan untuk meningkatkan capaian target kinerja Satlinmas'],
        ]],
        'B' => ['dimensi' => 'Manajemen Strategi', 'nama' => 'Kebijakan', 'bobot' => 24, 'halaman' => 18, 'indikator' => [
            'B1' => [105, 'Adanya SK Lurah/Kepala Desa tentang pembentukan Satlinmas'],
            'B2' => [105, 'Adanya SK Bupati/Walikota terkait pengukuhan pengangkatan Satlinmas'],
            'B3' => [99, 'Adanya visi dan Misi bagian dari RPJMD yang mengarah pada FUNGSI Satlinmas'],
            'B4' => [101, 'Adanya pedoman penyelenggaraan Satlinmas dalam bentuk regulasi/SOP/Juknis/Juklak yang dibuat pemerintah daerah (pemda) Kab./Kota'],
            'B5' => [103, 'Adanya sosialisasi regulasi/kebijakan terkait Penyelenggaraan Trantibumlinmas'],
            'B6' => [97, 'Adanya instrumen periodik (bulanan/triwulan/semester) monitoring pelaksanaan program-kegiatan Satlinmas di Kab./Kota'],
            'B7' => [96, 'Adanya kegiatan monitoring pelaksanaan program-kegiatan Satlinmas di desa/kelurahan secara periodik (bulanan/triwulan/semester)'],
            'B8' => [98, 'Adanya instrumen evaluasi tahunan pelaksanaan program-kegiatan Satlinmas di Kab./Kota'],
            'B9' => [98, 'Adanya kegiatan evaluasi tahunan pelaksanaan program-kegiatan Satlinmas di Desa/Kelurahan'],
            'B10' => [98, 'Adanya kegiatan pembahasan hasil evaluasi-monitoring pelaksanaan Satlinmas di Kab./Kota (internal-eksternal pemerintah Kab./Kota)'],
        ]],
        'C' => ['dimensi' => 'Manajemen Sumber Daya Manusia', 'nama' => 'Peningkatan Kapasitas', 'bobot' => 608, 'halaman' => 18, 'indikator' => [
            'C1' => [246, 'Adanya kegiatan peningkatan kapasitas SDM bagi anggota Satlinmas di Kab./Kota'],
            'C2' => [266, 'Adanya pemberian reward (penghargaan) kepada anggota Satlinmas yang berprestasi'],
            'C3' => [245, 'Adanya pemberian reward (penghargaan) kepada anggota Satlinmas yang mengabdi lebih dari 30 tahun'],
            'C4' => [243, 'Adanya program unggulan untuk meningkatkan kualitas anggota Satlinmas'],
        ]],
        'D' => ['dimensi' => 'Manajemen Sistem', 'nama' => 'Pemberdayaan', 'bobot' => 204, 'halaman' => 19, 'indikator' => [
            'D1' => [252, 'Adanya data pokok jumlah anggota Satlinmas kab/kota'],
            'D2' => [264, 'Adanya data pokok jumlah anggota Satlinmas desa/kelurahan'],
            'D3' => [244, 'Adanya alokasi anggaran dalam RPJMD Kab./Kota terkait FUNGSI Satlinmas'],
            'D4' => [241, 'Adanya program/kegiatan pemerintah daerah (pemda) Kab./Kota terkait FUNGSI Satlinmas yang telah terealisasi, berapa anggarannya'],
        ]],
        'E' => ['dimensi' => 'Manajemen Sistem', 'nama' => 'Sarana dan Prasarana', 'bobot' => 68, 'halaman' => 19, 'indikator' => [
            'E1' => [508, 'Adanya sarana dan prasarana dalam penanganan gangguan tibumtranmas, bencana dan kebakaran di Kab./Kota'],
            'E2' => [492, 'Adanya bantuan/hibah dalam pemenuhan ketersediaan sarana dan prasarana gangguan tibumtranmas, bencana dan kebakaran dari pemerintah daerah (pemda) Kab./Kota'],
        ]],
    ],
];

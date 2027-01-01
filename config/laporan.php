<?php

/*
 * Klasifikasi laporan anggota (WhatsApp, portal, PWA, API).
 * module = tempat satu-satunya data disimpan; links = menu lain yang menampilkan laporan yang sama.
 */
return [
    'categories' => [
        'patroli' => ['name' => 'Patroli wilayah', 'module' => 'kegiatan', 'links' => [], 'details' => ['jenis' => 'patroli'], 'text' => 'hasil', 'people' => 'peserta'],
        'ronda_malam' => ['name' => 'Ronda malam', 'module' => 'kegiatan', 'links' => ['poskamling'], 'details' => ['jenis' => 'ronda_malam'], 'text' => 'hasil', 'people' => 'peserta'],
        'siskamling' => ['name' => 'Siskamling', 'module' => 'kegiatan', 'links' => ['poskamling'], 'details' => ['jenis' => 'siskamling'], 'text' => 'hasil', 'people' => 'peserta'],
        'pengamanan' => ['name' => 'Pengamanan kegiatan', 'module' => 'kegiatan', 'links' => ['penugasan'], 'details' => ['jenis' => 'pengamanan_masyarakat'], 'text' => 'hasil', 'people' => 'peserta'],
        'kondisi_poskamling' => ['name' => 'Kondisi poskamling', 'module' => 'lapangan', 'links' => ['poskamling'], 'details' => ['jenis' => 'kondisi_poskamling'], 'text' => 'uraian'],
        'posyandu' => ['name' => 'Kegiatan Posyandu 6 SPM', 'module' => 'posyandu', 'links' => [], 'details' => ['bidang' => 'trantibumlinmas'], 'text' => 'layanan'],
        'pelatihan' => ['name' => 'Pelatihan', 'module' => 'kapasitas', 'links' => [], 'details' => ['jenis' => 'pelatihan'], 'text' => 'hasil', 'people' => 'peserta'],
        'kerusakan' => ['name' => 'Kerusakan perlengkapan', 'module' => 'lapangan', 'links' => ['sarpras'], 'details' => ['jenis' => 'kerusakan_perlengkapan'], 'text' => 'uraian'],
        'gangguan' => ['name' => 'Gangguan ketertiban', 'module' => 'aduan', 'links' => [], 'details' => ['jenis' => 'ketertiban'], 'text' => 'uraian', 'priority' => 'sedang'],
        'darurat' => ['name' => 'Kejadian darurat', 'module' => 'kedaruratan', 'links' => [], 'details' => ['jenis' => 'lainnya', 'status' => 'tercatat'], 'text' => 'tindakan', 'priority' => 'tinggi'],
    ],
    // Modul yang koordinatnya wajib saat laporan dibuat.
    'location_required' => ['kegiatan'],
    'priorities' => ['rendah', 'sedang', 'tinggi', 'kritis'],
    'handling' => ['tercatat' => 'Tercatat', 'dikoordinasikan' => 'Dikoordinasikan', 'selesai' => 'Selesai'],
    'verify' => ['menunggu' => 'Menunggu verifikasi', 'terverifikasi' => 'Terverifikasi', 'perbaikan' => 'Perlu perbaikan', 'ditolak' => 'Ditolak'],
    'sources' => ['web' => 'Web', 'whatsapp' => 'WhatsApp', 'portal' => 'Portal anggota', 'api' => 'API', 'publik' => 'Aduan publik'],
    'retention_years' => (int) env('SILISDA_RETENTION_YEARS', 5),
    'satellite_tiles' => env('SILISDA_SATELLITE_TILES'),
    'satellite_attribution' => env('SILISDA_SATELLITE_ATTRIBUTION', ''),
    'map_tiles' => env('SILISDA_MAP_TILES', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
    'map_attribution' => env('SILISDA_MAP_ATTRIBUTION', '© kontributor OpenStreetMap'),
];

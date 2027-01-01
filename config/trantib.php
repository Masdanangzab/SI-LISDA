<?php

/*
 * Tahap penindakan nonyustisial menurut Lampiran Permendagri 16 Tahun 2023, huruf A.2.b.3:
 * surat pernyataan 7 hari kerja, lalu surat peringatan pertama 3 hari, kedua 2 hari, dan ketiga 1 hari.
 * Hari libur nasional tidak dihitung otomatis; tanggal tenggat dapat diubah petugas.
 */
return [
    'stages' => [
        'temuan' => ['name' => 'Temuan', 'days' => null],
        'pernyataan' => ['name' => 'Surat pernyataan', 'days' => 7, 'work' => true],
        'sp1' => ['name' => 'Surat peringatan pertama', 'days' => 3],
        'sp2' => ['name' => 'Surat peringatan kedua', 'days' => 2],
        'sp3' => ['name' => 'Surat peringatan ketiga', 'days' => 1],
        'penertiban' => ['name' => 'Penertiban', 'days' => null],
    ],
    'outcomes' => ['patuh' => 'Patuh', 'ditertibkan' => 'Ditertibkan', 'ppns' => 'Dilimpahkan ke PPNS', 'dihentikan' => 'Dihentikan'],
    'categories' => [
        'pkl' => 'Pedagang kaki lima', 'reklame' => 'Reklame', 'bangunan' => 'Bangunan dan perizinan', 'usaha' => 'Tempat usaha', 'miras' => 'Minuman beralkohol',
        'kebersihan' => 'Kebersihan dan sampah', 'hewan' => 'Hewan ternak', 'jalan' => 'Jalan dan fasilitas umum', 'sosial' => 'Ketertiban sosial', 'lainnya' => 'Lainnya',
    ],
    'subjects' => ['perorangan' => 'Perorangan', 'kelompok' => 'Kelompok masyarakat', 'badan' => 'Badan usaha atau badan hukum'],
    'topics' => ['ketertiban' => 'Ketertiban umum', 'keamanan' => 'Keamanan lingkungan', 'kebakaran' => 'Kebakaran', 'bencana' => 'Bencana', 'posyandu' => 'Posyandu', 'linmas' => 'Satlinmas'],
];

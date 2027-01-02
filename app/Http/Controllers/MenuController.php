<?php

namespace App\Http\Controllers;

use App\Support\Navigation;
use Illuminate\Support\Facades\Gate;

/** Pintu masuk ringkas: memilih jenis laporan dan melihat semua menu. */
class MenuController extends Controller
{
    /** Kata sehari-hari agar pencarian menu menemukan halamannya. */
    public const WORDS = [
        'Kegiatan' => 'patroli ronda siskamling pengamanan bencana sosial', 'Laporan lapangan' => 'kerusakan dokumentasi', 'Poskamling' => 'pos kamling ronda', 'Sarana prasarana' => 'barang aset seragam peralatan inventaris',
        'Peningkatan kapasitas' => 'pelatihan bimtek sosialisasi sertifikat', 'Aduan gangguan' => 'keluhan warga trantibum', 'Register 112' => 'darurat kebakaran call center', 'e-KTA Satlinmas' => 'kartu tanda anggota cetak nomor registrasi',
        'Rekap laporan' => 'unduh excel pdf bulanan tahunan cetak', 'Kelompok rentan' => 'lansia disabilitas ibu hamil balita', 'Wilayah dan akun' => 'pengguna kata sandi desa kecamatan', 'Akun saya' => 'kata sandi password profil',
        'Jadwal dan piket' => 'ronda', 'Penugasan dan absensi' => 'surat perintah tugas hadir', 'Anggaran' => 'pagu realisasi dana', 'Kebijakan dan evaluasi' => 'sk pedoman rpjmd', 'Data anggota' => 'linmas nik impor tambah', 'Penertiban Perda' => 'pelanggaran surat peringatan',
    ];

    /** Jenis laporan menurut pertanyaan petugas: apa yang ingin dilaporkan? */
    private const CHOICES = [
        'Paling sering dipakai' => [
            'kegiatan' => ['activity', 'Kegiatan Satlinmas', 'Patroli, ronda malam, siskamling, pengamanan, bencana, sosial'],
            'posyandu' => ['heart', 'Kegiatan kader Posyandu', 'Layanan Trantibumlinmas oleh kader Posyandu'],
            'aduan' => ['alert', 'Aduan atau gangguan', 'Keluhan warga, gangguan ketertiban dan ketenteraman'],
            'kedaruratan' => ['phone', 'Kejadian darurat', 'Kebakaran, bencana, atau kejadian yang ditangani bersama 112'],
        ],
        'Pelatihan' => [
            'kapasitas' => ['award', 'Pelatihan Satlinmas', 'Pelatihan, bimtek, sosialisasi, simulasi'],
            'kapasitas_kader' => ['award', 'Pelatihan kader Posyandu', 'Pengembangan kapasitas kader'],
        ],
        'Pos, sarana, dan lapangan' => [
            'poskamling' => ['post', 'Daftarkan poskamling', 'Lokasi, kondisi, dan perlengkapan pos'],
            'lapangan' => ['pin', 'Kondisi lapangan', 'Kerusakan pos atau perlengkapan, dokumentasi'],
            'sarpras' => ['box', 'Sarana prasarana', 'Barang baru, jumlah, dan kondisinya'],
        ],
        'Laporan lainnya' => [
            'pemilu' => ['inbox', 'Pemilu, Pilkada, Pilkades', 'Pengamanan TPS, kerawanan, kejadian'],
            'rentan' => ['users', 'Kelompok rentan', 'Jumlah lansia, disabilitas, ibu hamil, balita'],
            'kebijakan' => ['file', 'Kebijakan dan evaluasi', 'SK, pedoman, sosialisasi, evaluasi'],
            'anggaran' => ['money', 'Anggaran', 'Pagu dan realisasi'],
        ],
    ];

    public function start()
    {
        $groups = array_filter(array_map(fn ($g) => array_filter($g, fn ($module) => Gate::allows('edit-module', $module), ARRAY_FILTER_USE_KEY), self::CHOICES));

        return view('start', ['groups' => $groups]);
    }

    public function all()
    {
        return view('menu', ['groups' => Navigation::groups()]);
    }
}

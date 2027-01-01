<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Draf materi edukasi umum. Baru terlihat masyarakat setelah diperiksa dan diterbitkan petugas kabupaten. */
class EducationSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('silisda_articles')->exists()) {
            return;
        }
        foreach ($this->items() as $slug => [$title, $category, $summary, $body]) {
            DB::table('silisda_articles')->insert(compact('slug', 'title', 'category', 'summary', 'body') + ['created_at' => now(), 'updated_at' => now()]);
        }
    }

    private function items(): array
    {
        return [
            'mengenal-trantibumlinmas' => ['Mengenal Trantibumlinmas', 'ketertiban', 'Apa arti ketenteraman, ketertiban umum, dan pelindungan masyarakat dalam kehidupan sehari-hari.',
                "Trantibumlinmas adalah singkatan dari ketenteraman, ketertiban umum, dan pelindungan masyarakat.\n\nKetenteraman dan ketertiban umum berarti warga dapat beraktivitas dengan aman, tertib, dan teratur. Pelindungan masyarakat berarti warga disiapkan dan dibantu ketika menghadapi bencana, kebakaran, atau gangguan keamanan.\n\nYang dapat dilakukan setiap warga:\n\n- Mematuhi peraturan daerah dan peraturan desa.\n- Menjaga kebersihan dan tidak menghalangi jalan umum.\n- Ikut ronda dan kegiatan lingkungan.\n- Melaporkan gangguan kepada Satlinmas, kantor desa, atau Satpol PP."],
            'siskamling-dan-ronda' => ['Menghidupkan siskamling di lingkungan', 'keamanan', 'Langkah sederhana agar pos dan ronda berjalan rutin dan bermanfaat.',
                "Siskamling berjalan baik bila warga tahu jadwal, tugas, dan siapa yang harus dihubungi.\n\n- Susun jadwal ronda bersama dan pasang di pos.\n- Siapkan senter, kentungan, buku tamu, dan nomor penting.\n- Lakukan ronda berdua atau lebih dan catat kejadian.\n- Jangan bertindak sendiri terhadap orang yang dicurigai. Amati, catat, lalu hubungi petugas.\n- Tidak main hakim sendiri dalam keadaan apa pun.\n\nAnggota Satlinmas dapat mencatat hasil ronda di SI-LISDA agar kebutuhan pos diketahui desa dan kabupaten."],
            'mencegah-kebakaran-di-rumah' => ['Mencegah kebakaran di rumah', 'kebakaran', 'Periksa kompor, listrik, dan jalur keluar sebelum terlambat.',
                "Banyak kebakaran rumah dapat dicegah dengan kebiasaan sederhana.\n\n- Jangan meninggalkan kompor yang menyala.\n- Periksa selang dan regulator gas. Bila tercium gas, jangan menyalakan api atau sakelar; buka pintu dan jendela.\n- Hindari colokan bertumpuk dan kabel yang terkelupas.\n- Jauhkan korek api dari anak-anak.\n- Jangan membakar sampah atau lahan.\n- Pastikan semua anggota keluarga tahu jalur keluar.\n\nBila terjadi kebakaran, selamatkan orang terlebih dahulu, menjauh dari bangunan, lalu hubungi 112."],
            'siaga-banjir' => ['Siaga menghadapi banjir', 'bencana', 'Yang perlu disiapkan sebelum, saat, dan setelah banjir.',
                "Sebelum banjir, bersihkan saluran air, simpan dokumen penting dalam wadah kedap air, dan sepakati tempat mengungsi bersama keluarga.\n\nSaat air naik:\n\n- Matikan aliran listrik bila aman dilakukan.\n- Pindah ke tempat lebih tinggi dan ikuti arahan petugas.\n- Jangan berjalan atau berkendara melewati arus.\n- Dahulukan anak, lansia, ibu hamil, dan penyandang disabilitas.\n\nSetelah surut, periksa rumah sebelum menyalakan listrik, bersihkan lumpur, dan gunakan air bersih. Dalam keadaan darurat, hubungi 112."],
            'satlinmas-di-desa' => ['Satlinmas, pelindung masyarakat di desa', 'linmas', 'Peran anggota Satlinmas dan cara bekerja sama dengan mereka.',
                "Satuan Pelindungan Masyarakat atau Satlinmas berasal dari warga desa dan kelurahan. Mereka membantu penanganan bencana, menjaga ketenteraman dan ketertiban, serta mendukung kegiatan sosial.\n\nWarga dapat bekerja sama dengan cara:\n\n- Mengenali anggota Satlinmas di lingkungan sendiri.\n- Menyampaikan informasi yang benar, lengkap dengan waktu dan lokasi.\n- Mengikuti latihan dan simulasi bencana.\n\nKartu anggota memiliki kode QR yang dapat dipindai untuk memastikan kartu masih berlaku."],
            'posyandu-6-spm' => ['Posyandu dan enam bidang layanan', 'posyandu', 'Posyandu melayani lebih dari kesehatan, termasuk ketenteraman dan ketertiban.',
                "Posyandu kini mendukung enam bidang standar pelayanan minimal:\n\n- Pendidikan\n- Kesehatan\n- Pekerjaan umum\n- Perumahan rakyat\n- Ketenteraman, ketertiban umum, dan pelindungan masyarakat\n- Sosial\n\nPada bidang ketenteraman dan ketertiban, kader bersama Satlinmas dapat memberi penyuluhan, membantu ketertiban saat layanan, dan meneruskan laporan warga kepada petugas.\n\nTanyakan jadwal Posyandu kepada kader atau kantor desa dan kelurahan Anda."],
        ];
    }
}

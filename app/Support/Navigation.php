<?php

namespace App\Support;

use Illuminate\Support\Facades\Gate;

/** Susunan menu sesuai kewenangan; dipakai bilah sisi dan jejak navigasi. */
final class Navigation
{
    public const POSYANDU = 'Posyandu 6 SPM Bidang Trantibumlinmas';

    /** @return list<array{title:string,items:list<array{label:string,icon:string,url:string,active:bool}>}> */
    public static function groups(): array
    {
        if (Gate::allows('member-portal')) {
            return self::build(['Portal anggota' => [
                ['Beranda', 'home', 'portal.home', [], ['portal.home', 'portal.report']], ['Kirim laporan', 'send', 'portal.form'], ['Data saya', 'users', 'portal.profile'],
                ['Notifikasi', 'bell', 'notifications'], ['Survei kepuasan', 'check', 'survey'], ['Akun', 'user', 'account'],
            ]]);
        }

        $m = fn (string $key, string $label, string $icon) => [$label, $icon, 'records', [$key], ['records:'.$key, 'records.new:'.$key, 'records.edit:'.$key]];

        $posyandu = [
            $m('posyandu', 'Laporan kegiatan kader', 'heart'), $m('kapasitas_kader', 'Pengembangan kapasitas kader', 'award'),
            ['Rekap bulanan', 'file', 'posyandu.recap'], ['Data kader', 'users', 'cadres', [], ['cadres', 'cadres.*'], 'view-cadres'], ['Daftar Posyandu', 'pin', 'ops.posyandu'],
        ];
        if (auth()->user()?->role === 'posyandu') {
            return self::build([self::POSYANDU => $posyandu, 'Akun' => [['Notifikasi', 'bell', 'notifications'], ['Akun saya', 'user', 'account']]]);
        }

        return self::build([
            'Utama' => [
                ['Dashboard', 'home', 'home'], ['Ruang kendali', 'screen', 'screen'], ['Semua laporan', 'inbox', 'reports.index', [], ['reports.*']], ['Peta', 'map', 'gis', [], ['gis', 'gis.*']], ['Notifikasi', 'bell', 'notifications'],
            ],
            'Satlinmas' => [
                ['Data anggota', 'users', 'members', [], ['members', 'members.show', 'members.new', 'members.edit', 'members.import'], 'view-members'], ['Usulan perubahan data', 'inbox', 'members.requests', [], [], 'edit-members'], ['e-KTA Satlinmas', 'card', 'cards', [], ['cards', 'card'], 'view-members'],
                ['Organisasi', 'org', 'ops.organization'], ['Struktur regu', 'team', 'v3.teams'], ['Jadwal dan piket', 'calendar', 'ops.schedules'],
                ['Penugasan dan absensi', 'check', 'ultimate.assignments', [], ['ultimate.assignments', 'ultimate.assignment']],
            ],
            'Operasional' => [
                $m('kegiatan', 'Kegiatan', 'activity'), $m('poskamling', 'Poskamling', 'post'), $m('lapangan', 'Laporan lapangan', 'pin'),
                $m('pemilu', 'Pemilu, Pilkada, Pilkades', 'inbox'), $m('rentan', 'Kelompok rentan', 'users'),
                $m('kapasitas', 'Peningkatan kapasitas', 'award'), ['Pemerataan pelatihan', 'chart', 'ops.training'],
                $m('sarpras', 'Sarana prasarana', 'box'), ['Persediaan sarana', 'chart', 'ops.stock'], $m('kebijakan', 'Kebijakan dan evaluasi', 'file'), $m('anggaran', 'Anggaran', 'money'),
            ],
            self::POSYANDU => $posyandu,
            'Aduan dan darurat' => [
                $m('aduan', 'Aduan gangguan', 'alert'), ['Moderasi aduan publik', 'inbox', 'ultimate.queue', [], [], 'manage-silisda'],
                ['Register 112', 'phone', 'call112', [], ['call112', 'records:kedaruratan', 'records.new:kedaruratan', 'records.edit:kedaruratan']], ['Peringatan dini', 'bell', 'v3.alerts'], ['Kualitas data', 'check', 'quality'],
            ],
            'Trantibum' => [
                ['Penertiban Perda', 'shield', 'cases', [], ['cases', 'cases.*']], ['Capaian layanan', 'chart', 'service'], ['Edukasi warga', 'book', 'articles', [], ['articles', 'articles.*'], 'manage-education'],
            ],
            'Evaluasi' => [
                ['Rekap laporan', 'file', 'recap'], ['Rekap pemantauan', 'chart', 'ultimate.command'], ['IPM Satlinmas', 'award', 'silisda.ipm.home', [], ['silisda.ipm.*'], 'view-ipm'], ['Calon bukti IPM', 'file', 'ultimate.candidates'],
                ['Indeks keaktifan', 'chart', 'v3.iks'], ['Data dasar indeks', 'chart', 'ultimate.iks'], ['Bobot indeks', 'settings', 'index.config', [], [], 'view-ipm'],
                ['Pusat bukti', 'box', 'ultimate.documents', [], [], 'view-evidence'], ['Sasaran kinerja', 'activity', 'performance', [], [], 'view-ipm'], ['Evaluasi inovasi', 'activity', 'ultimate.innovation', [], [], 'view-ipm'], ['Hasil survei', 'chart', 'survey.result', [], [], 'view-ipm'], ['Asisten analisis', 'spark', 'ultimate.assistant'],
            ],
            'Administrasi' => [
                ['Wilayah dan akun', 'settings', 'admin', [], ['admin', 'admin.*'], 'manage-silisda'], ['Kesiapan peluncuran', 'check', 'launch', [], [], 'manage-silisda'], ['WhatsApp', 'chat', 'whatsapp', [], [], 'manage-silisda'], ['Token API', 'key', 'tokens', [], [], 'manage-silisda'],
                ['AI rekomendasi', 'spark', 'v3.ai', [], ['v3.ai', 'v3.ai.run'], 'manage-silisda'], ['Log audit', 'shield', 'audit', [], [], 'view-audit'], ['Survei kepuasan', 'check', 'survey'], ['Akun saya', 'user', 'account'],
            ],
        ]);
    }

    /** Menu cepat di bagian bawah layar ponsel. */
    public static function tabs(): array
    {
        $items = Gate::allows('member-portal')
            ? [['Beranda', 'home', 'portal.home'], ['Lapor', 'send', 'portal.form'], ['Notifikasi', 'bell', 'notifications']]
            : (auth()->user()?->role === 'posyandu' ? [['Laporan', 'heart', 'records', ['posyandu'], ['records:posyandu', 'records.new:posyandu', 'records.edit:posyandu']], ['Kader', 'users', 'cadres', [], ['cadres', 'cadres.*']], ['Rekap', 'file', 'posyandu.recap']]
            : [['Dashboard', 'home', 'home'], ['Laporan', 'inbox', 'reports.index', [], ['reports.*']], ['Peta', 'map', 'gis', [], ['gis', 'gis.*']]]);

        return self::build(['' => $items])[0]['items'];
    }

    private static function build(array $groups): array
    {
        $out = [];
        $module = request()->route('module');
        $module = is_string($module) ? $module : '';
        foreach ($groups as $title => $items) {
            $rows = [];
            foreach ($items as $i) {
                [$label, $icon, $route, $params, $match, $ability] = $i + [3 => [], 4 => [], 5 => null];
                if ($ability && Gate::denies($ability)) {
                    continue;
                }
                $active = false;
                foreach ($match ?: [$route] as $p) {
                    [$name, $mod] = explode(':', $p) + [1 => null];
                    $active = $active || (request()->routeIs($name) && ($mod === null || $mod === $module));
                }
                $rows[] = ['label' => $label, 'icon' => $icon, 'url' => route($route, $params), 'active' => $active];
            }
            if ($rows) {
                $out[] = ['title' => $title, 'items' => $rows];
            }
        }

        return $out;
    }
}

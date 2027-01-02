<?php

namespace App\Support;

use Illuminate\Support\Facades\Gate;

/**
 * Susunan menu sesuai kewenangan. Bilah sisi hanya memuat menu utama; halaman yang sejenis menjadi tab di dalamnya.
 * Setiap halaman tetap dapat dicapai lewat tab, pencarian menu, atau halaman Semua menu.
 */
final class Navigation
{
    public const POSYANDU = 'Posyandu 6 SPM Bidang Trantibumlinmas';

    /** @return list<array{title:string,items:list<array{label:string,icon:string,url:string,active:bool,tabs:list<array{label:string,icon:string,url:string,active:bool}>}>}> */
    public static function groups(): array
    {
        $account = ['Akun dan notifikasi', 'user', [['Akun saya', 'user', 'account'], ['Notifikasi', 'bell', 'notifications'], ['Survei kepuasan', 'check', 'survey']]];
        if (Gate::allows('member-portal')) {
            return self::build(['Portal anggota' => [
                ['Beranda', 'home', [['Beranda', 'home', 'portal.home', [], ['portal.home', 'portal.report']]]], ['Kirim laporan', 'send', [['Kirim laporan', 'send', 'portal.form']]],
                ['Data saya', 'users', [['Data saya', 'users', 'portal.profile']]], $account,
            ]]);
        }

        $m = fn (string $key, string $label, string $icon) => [$label, $icon, 'records', [$key], ['records:'.$key, 'records.new:'.$key, 'records.edit:'.$key]];
        $start = ['Buat laporan', 'send', [['Buat laporan', 'send', 'report.start', [], [], 'edit-records']]];

        $posyandu = [
            $m('posyandu', 'Laporan kegiatan kader', 'heart'), $m('kapasitas_kader', 'Pengembangan kapasitas kader', 'award'),
            ['Rekap bulanan', 'file', 'posyandu.recap'], ['Data kader', 'users', 'cadres', [], ['cadres', 'cadres.*'], 'view-cadres'], ['Daftar Posyandu', 'pin', 'ops.posyandu'],
        ];
        if (auth()->user()?->role === 'posyandu') {
            return self::build([self::POSYANDU => [$start, ...array_map(fn ($i) => [$i[0], $i[1], [$i]], $posyandu)], 'Akun' => [$account]]);
        }

        return self::build([
            'Utama' => [
                ['Beranda', 'home', [['Dashboard', 'home', 'home'], ['Ruang kendali', 'screen', 'screen']]],
                $start,
                ['Semua laporan', 'inbox', [['Semua laporan', 'inbox', 'reports.index', [], ['reports.*']]]],
                ['Peta', 'map', [['Peta', 'map', 'gis', [], ['gis', 'gis.*']]]],
            ],
            'Satlinmas' => [
                ['Anggota dan regu', 'users', [
                    ['Data anggota', 'users', 'members', [], ['members', 'members.show', 'members.new', 'members.edit', 'members.import'], 'view-members'], ['Usulan perubahan data', 'inbox', 'members.requests', [], [], 'edit-members'],
                    ['Organisasi', 'org', 'ops.organization'], ['Struktur regu', 'team', 'v3.teams'],
                ]],
                ['e-KTA Satlinmas', 'card', [['e-KTA Satlinmas', 'card', 'cards', [], ['cards', 'card'], 'view-members']]],
                ['Jadwal dan tugas', 'calendar', [['Jadwal dan piket', 'calendar', 'ops.schedules'], ['Penugasan dan absensi', 'check', 'ultimate.assignments', [], ['ultimate.assignments', 'ultimate.assignment']]]],
                ['Kegiatan', 'activity', [$m('kegiatan', 'Kegiatan', 'activity'), $m('lapangan', 'Laporan lapangan', 'pin'), $m('pemilu', 'Pemilu, Pilkada, Pilkades', 'inbox')]],
                ['Poskamling dan sarana', 'post', [$m('poskamling', 'Poskamling', 'post'), $m('sarpras', 'Sarana prasarana', 'box'), ['Persediaan sarana', 'chart', 'ops.stock']]],
                ['Pelatihan', 'award', [$m('kapasitas', 'Peningkatan kapasitas', 'award'), ['Pemerataan pelatihan', 'chart', 'ops.training']]],
            ],
            'Pelayanan' => [
                [self::POSYANDU, 'heart', $posyandu],
                ['Aduan dan darurat', 'alert', [
                    $m('aduan', 'Aduan gangguan', 'alert'), ['Moderasi aduan publik', 'inbox', 'ultimate.queue', [], [], 'manage-silisda'],
                    ['Register 112', 'phone', 'call112', [], ['call112', 'records:kedaruratan', 'records.new:kedaruratan', 'records.edit:kedaruratan']], ['Peringatan dini', 'bell', 'v3.alerts'],
                ]],
                ['Penertiban dan edukasi', 'shield', [
                    ['Penertiban Perda', 'shield', 'cases', [], ['cases', 'cases.*']], ['Capaian layanan', 'chart', 'service'], ['Edukasi warga', 'book', 'articles', [], ['articles', 'articles.*'], 'manage-education'],
                ]],
            ],
            'Rekap dan penilaian' => [
                ['Rekap', 'file', [['Rekap laporan', 'file', 'recap'], ['Rekap pemantauan', 'chart', 'ultimate.command'], ['Kualitas data', 'check', 'quality']]],
                ['Data wilayah', 'org', [$m('rentan', 'Kelompok rentan', 'users'), $m('kebijakan', 'Kebijakan dan evaluasi', 'file'), $m('anggaran', 'Anggaran', 'money')]],
                ['IPM dan bukti', 'award', [['IPM Satlinmas', 'award', 'silisda.ipm.home', [], ['silisda.ipm.*'], 'view-ipm'], ['Calon bukti IPM', 'file', 'ultimate.candidates'], ['Pusat bukti', 'box', 'ultimate.documents', [], [], 'view-evidence']]],
                ['Indeks dan kinerja', 'chart', [
                    ['Indeks keaktifan', 'chart', 'v3.iks'], ['Data dasar indeks', 'chart', 'ultimate.iks'], ['Bobot indeks', 'settings', 'index.config', [], [], 'view-ipm'], ['Sasaran kinerja', 'activity', 'performance', [], [], 'view-ipm'],
                    ['Evaluasi inovasi', 'activity', 'ultimate.innovation', [], [], 'view-ipm'], ['Hasil survei', 'chart', 'survey.result', [], [], 'view-ipm'], ['Asisten analisis', 'spark', 'ultimate.assistant'],
                ]],
            ],
            'Pengaturan' => [
                ['Pengaturan aplikasi', 'settings', [
                    ['Wilayah dan akun', 'settings', 'admin', [], ['admin', 'admin.*'], 'manage-silisda'], ['Kesiapan peluncuran', 'check', 'launch', [], [], 'manage-silisda'], ['WhatsApp', 'chat', 'whatsapp', [], [], 'manage-silisda'], ['Token API', 'key', 'tokens', [], [], 'manage-silisda'],
                    ['AI rekomendasi', 'spark', 'v3.ai', [], ['v3.ai', 'v3.ai.run'], 'manage-silisda'], ['Log audit', 'shield', 'audit', [], [], 'view-audit'],
                ]],
                $account,
            ],
        ]);
    }

    /** Menu cepat di bagian bawah layar ponsel. */
    public static function tabs(): array
    {
        $start = ['Lapor', 'send', 'report.start', [], [], 'edit-records'];
        $items = Gate::allows('member-portal')
            ? [['Beranda', 'home', 'portal.home'], ['Lapor', 'send', 'portal.form'], ['Notifikasi', 'bell', 'notifications']]
            : (auth()->user()?->role === 'posyandu' ? [$start, ['Laporan', 'heart', 'records', ['posyandu'], ['records:posyandu', 'records.new:posyandu', 'records.edit:posyandu']], ['Kader', 'users', 'cadres', [], ['cadres', 'cadres.*']], ['Rekap', 'file', 'posyandu.recap']]
            : [['Beranda', 'home', 'home'], $start, ['Laporan', 'inbox', 'reports.index', [], ['reports.*']], ['Peta', 'map', 'gis', [], ['gis', 'gis.*']]]);

        return self::links($items);
    }

    private static function build(array $groups): array
    {
        $out = [];
        foreach ($groups as $title => $hubs) {
            $rows = [];
            foreach ($hubs as [$label, $icon, $pages]) {
                if ($tabs = self::links($pages)) {
                    // Menu utama membuka halaman pertama yang boleh dibuka akun ini.
                    $rows[] = ['label' => $label, 'icon' => $icon, 'url' => $tabs[0]['url'], 'active' => in_array(true, array_column($tabs, 'active'), true), 'tabs' => $tabs];
                }
            }
            if ($rows) {
                $out[] = ['title' => $title, 'items' => $rows];
            }
        }

        return $out;
    }

    private static function links(array $items): array
    {
        $module = request()->route('module');
        $module = is_string($module) ? $module : '';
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

        return $rows;
    }
}

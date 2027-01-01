<?php

namespace Database\Seeders;

use App\Http\Controllers\EvaluationController;
use App\Http\Controllers\TrantibController;
use App\Http\Controllers\V3Controller;
use App\Models\User;
use App\Services\ReportService;
use App\Support\Members;
use App\Support\Scope;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * DATA SINTETIS untuk uji dan pelatihan. Semua nama, NIK (awalan 99), nomor HP (0800), dan titik peta adalah
 * buatan acak; titik peta tidak menunjukkan letak desa yang sebenarnya. Menolak berjalan di produksi.
 */
class DemoSeeder extends Seeder
{
    public const ACCOUNTS = ['admin', 'kabupaten', 'verifikator', 'kecamatan', 'desa', 'kepala_pelaksana', 'posyandu', 'pimpinan', 'auditor'];

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new \RuntimeException('DemoSeeder tidak boleh dijalankan di produksi.');
        }
        if (DB::table('members')->exists()) {
            throw new \RuntimeException('Data anggota sudah ada; DemoSeeder hanya untuk database kosong.');
        }
        $this->call(DatabaseSeeder::class);
        mt_srand(2026);
        $password = env('SILISDA_DEMO_PASSWORD') ?: Str::password(18, symbols: false);

        // Satu kecamatan diisi penuh agar menu tingkat kecamatan dan desa bermakna.
        $district = DB::table('districts')->orderBy('id')->first();
        $main = DB::table('villages')->where('district_id', $district->id)->orderBy('id')->limit(8)->get();
        $villages = $main->concat(DB::table('villages')->where('district_id', '<>', $district->id)->orderBy('id')->get()->groupBy('district_id')->flatMap(fn ($g) => $g->take(2)))->values();
        $home = $main->first();

        $users = [];
        foreach (self::ACCOUNTS as $role) {
            $users[$role] = User::create(['name' => 'Contoh '.Scope::LABELS[$role], 'email' => $role.'@contoh.test', 'password' => $password, 'role' => $role, 'active' => true,
                'district_id' => $role === 'kecamatan' ? $district->id : null, 'village_id' => in_array($role, ['desa', 'kepala_pelaksana', 'posyandu'], true) ? $home->id : null]);
        }
        Auth::login($users['kabupaten']);

        $members = [];
        $first = ['Ahmad', 'Budi', 'Citra', 'Dewi', 'Eko', 'Fitri', 'Galih', 'Hadi', 'Indah', 'Joko', 'Kartika', 'Lutfi', 'Maya', 'Nanda', 'Oki', 'Putri', 'Rahmat', 'Sari', 'Tono', 'Umi', 'Wahyu', 'Yani'];
        $n = 0;
        foreach ($villages as $v) {
            foreach (range(1, $v->id === $home->id ? 14 : mt_rand(4, 7)) as $i) {
                $n++;
                $members[$v->id][] = Members::save([
                    'village_id' => $v->id, 'name' => $first[mt_rand(0, 21)].' Contoh '.str_pad((string) $n, 3, '0', STR_PAD_LEFT), 'nik' => '99'.str_pad((string) $n, 14, '0', STR_PAD_LEFT),
                    'gender' => mt_rand(0, 3) ? 'L' : 'P', 'birth_place' => 'Kota Contoh', 'birth_date' => mt_rand(1970, 2003).'-0'.mt_rand(1, 9).'-1'.mt_rand(0, 9), 'education' => ['SMA/SMK', 'SMP', 'S1/D4'][mt_rand(0, 2)], 'occupation' => 'Pekerjaan contoh',
                    'address' => 'Alamat contoh '.$n, 'phone' => '0800'.str_pad((string) (1000000 + $n), 8, '0', STR_PAD_LEFT), 'position' => mt_rand(0, 9) ? ($i === 1 ? 'Komandan Regu' : 'Anggota') : null,
                    'sk_number' => mt_rand(0, 6) ? 'SK/CONTOH/'.$n : null, 'appointed_on' => mt_rand(2018, 2025).'-03-01', 'active' => mt_rand(0, 14) > 0 || $i === 1,
                ]);
            }
        }
        $member = new User(['name' => DB::table('members')->where('id', $members[$home->id][0])->value('name'), 'email' => 'anggota@contoh.test', 'password' => $password, 'role' => 'anggota', 'active' => true]);
        $member->forceFill(['member_id' => $members[$home->id][0]])->save();

        DB::table('silisda_profile_requests')->insert(['member_id' => $member->member_id, 'payload' => Crypt::encryptString(json_encode(['address' => 'Alamat contoh baru', 'occupation' => 'Petani contoh'])), 'status' => 'menunggu', 'created_at' => now(), 'updated_at' => now()]);
        $service = app(ReportService::class);
        $make = function (string $module, object $v, string $title, array $details, array $extra = []) use ($service, $users) {
            $date = $extra['record_date'] ?? now()->subDays(mt_rand(0, 330))->toDateString();
            $id = $service->create($module, ['village_id' => $v->id, 'title' => $title, 'record_date' => $date, 'details' => $details, ...$this->point(), ...$extra], [$this->photo()])['id'];
            if (mt_rand(0, 9) < 7) {
                $service->verify($id, 'terverifikasi', 'Data contoh diperiksa.', $users['verifikator']);
            } elseif (mt_rand(0, 4) === 0) {
                $service->verify($id, 'perbaikan', 'Contoh: lengkapi uraian hasil.', $users['verifikator']);
            }

            return $id;
        };
        $kinds = ['patroli', 'ronda_malam', 'siskamling', 'pengamanan_masyarakat', 'pengamanan_fasum', 'deteksi_dini', 'sosial', 'pembinaan'];
        $posts = [];
        foreach ($villages as $v) {
            $posts[$v->id] = $make('poskamling', $v, 'Pos Contoh '.$v->name, ['kondisi' => ['baik', 'baik', 'rusak_ringan', 'rusak_berat'][mt_rand(0, 3)], 'alamat' => 'Alamat contoh', 'perlengkapan' => 'kurang', 'aktif' => mt_rand(0, 4) ? 'aktif' : 'tidak_aktif']);
            foreach (range(1, $v->id === $home->id ? 10 : mt_rand(1, 4)) as $_) {
                $k = $kinds[mt_rand(0, 7)];
                $id = $make('kegiatan', $v, 'Contoh '.str_replace('_', ' ', $k).' '.$v->name, ['jenis' => $k, 'peserta' => mt_rand(3, 20), 'lokasi' => 'Lokasi contoh', 'hasil' => 'Kegiatan contoh berjalan sesuai rencana.'], in_array($k, ['ronda_malam', 'siskamling'], true) ? ['post_id' => $posts[$v->id]] : []);
                foreach (array_slice($members[$v->id], 0, 3) as $m) {
                    DB::table('silisda_participants')->insert(['record_id' => $id, 'member_id' => $m, 'presence' => 'hadir', 'created_at' => now(), 'updated_at' => now()]);
                }
            }
        }
        foreach ($villages->take(14) as $i => $v) {
            $id = $make('kapasitas', $v, 'Pelatihan contoh '.($i + 1), ['jenis' => ['pelatihan', 'bimtek', 'simulasi_bencana', 'pertolongan_pertama'][$i % 4], 'peserta' => 12, 'penyelenggara' => 'Penyelenggara contoh', 'hasil' => 'Peserta mengikuti materi.']);
            foreach (array_slice($members[$v->id], 0, 4) as $m) {
                DB::table('silisda_participants')->insert(['record_id' => $id, 'member_id' => $m, 'presence' => 'hadir', 'competency' => 'Kompetensi contoh', 'score_before' => $s = mt_rand(40, 70), 'score_after' => $s + mt_rand(5, 25), 'created_at' => now(), 'updated_at' => now()]);
            }
            $make('sarpras', $v, 'Barang contoh '.($i + 1), ['kategori' => ['rompi', 'senter', 'helm', 'alat_komunikasi'][$i % 4], 'jenis' => 'Perlengkapan contoh', 'jumlah' => mt_rand(4, 30), 'kondisi' => ['baik', 'baik', 'rusak_ringan'][$i % 3], 'sumber' => 'pengadaan']);
            DB::table('silisda_posyandu')->insert(['village_id' => $v->id, 'name' => 'Posyandu Contoh '.($i + 1), 'address' => 'Alamat contoh', ...array_intersect_key($this->point(), ['lat' => 1, 'lon' => 1]), 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
            $pos = DB::table('silisda_posyandu')->where('village_id', $v->id)->value('id');
            $cadres = [];
            foreach (range(1, 3) as $k) {
                $cadres[] = DB::table('silisda_cadres')->insertGetId(['village_id' => $v->id, 'posyandu_id' => $pos, 'name' => $first[($i * 3 + $k) % 22].' Kader '.str_pad((string) ($i * 3 + $k), 2, '0', STR_PAD_LEFT), 'gender' => $k === 3 ? 'L' : 'P', 'sk_number' => 'SK/CONTOH/KDR', 'since' => '2025-02-01', 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
            }
            foreach ([['deteksi_dini_dan_cegah_dini', 'Pendataan kerawanan contoh'], ['edukasi_kesiapsiagaan_bencana', 'Edukasi siaga banjir contoh']] as $k => [$jenis, $title]) {
                $id = $make('posyandu', $v, $title.' '.($i + 1), ['jenis' => $jenis, 'bidang' => 'trantibumlinmas', 'layanan' => 'Kegiatan contoh oleh kader', 'jumlah' => mt_rand(10, 60)], ['posyandu_id' => $pos, 'record_date' => now()->subDays($k * 25 + $i % 5)->toDateString()]);
                DB::table('silisda_record_cadres')->insert(array_map(fn ($c) => ['record_id' => $id, 'cadre_id' => $c, 'created_at' => now()], array_slice($cadres, 0, 2)));
            }
            $make('rentan', $v, 'Data kelompok rentan contoh '.($i + 1), ['lansia' => mt_rand(20, 90), 'disabilitas' => mt_rand(2, 15), 'ibu_hamil' => mt_rand(3, 20), 'balita' => mt_rand(30, 120), 'lainnya' => 0, 'sumber' => 'Pendataan contoh']);
            if ($i % 3 === 0) {
                $make('pemilu', $v, 'Pengamanan TPS contoh '.($i + 1), ['pemilihan' => 'pilkades', 'tahap' => 'pemungutan_suara', 'jenis' => 'pengamanan_TPS', 'tps' => 4, 'petugas' => 8, 'uraian' => 'Pengamanan contoh berjalan tertib.']);
                $id = $make('kapasitas_kader', $v, 'Pelatihan kader contoh '.($i + 1), ['jenis' => 'pelatihan', 'materi' => 'Kesiapsiagaan bencana', 'penyelenggara' => 'Penyelenggara contoh', 'hasil' => 'Kader mengikuti materi.'], ['record_date' => now()->subDays($i)->toDateString()]);
                DB::table('silisda_record_cadres')->insert(array_map(fn ($c) => ['record_id' => $id, 'cadre_id' => $c, 'created_at' => now()], $cadres));
            }
            $case = $make($i % 3 ? 'aduan' : 'kedaruratan', $v, 'Kejadian contoh '.($i + 1), $i % 3 ? ['jenis' => 'ketertiban', 'lokasi' => 'Lokasi contoh', 'uraian' => 'Uraian aduan contoh.'] : ['jenis' => 'bencana', 'status' => 'tercatat', 'lokasi' => 'Lokasi contoh', 'tindakan' => 'Tindakan contoh.'], ['priority' => ['sedang', 'tinggi', 'kritis', 'rendah'][$i % 4], 'record_date' => now()->subDays(mt_rand(0, 20))->toDateString()]);
            if ($i % 2) {
                $service->followUp($case, $i % 4 === 1 ? 'dikoordinasikan' : 'selesai', 'Tindak lanjut contoh.', 'Instansi contoh', [], $users['kabupaten']);
            }
        }
        $make('aduan', $home, 'Aduan contoh desa utama', ['jenis' => 'ketenteraman', 'lokasi' => 'Lokasi contoh', 'uraian' => 'Uraian aduan contoh.'], ['priority' => 'sedang']);
        foreach ([['sk_pembentukan', 'SK contoh pembentukan'], ['pedoman', 'Pedoman contoh']] as [$j, $t]) {
            $make('kebijakan', $home, $t, ['jenis' => $j, 'nomor' => 'CONTOH/1']);
        }
        $make('anggaran', $home, 'Anggaran contoh', ['pagu' => 50000000, 'realisasi' => 32000000]);

        // Laporan anggota lewat portal: masih menunggu, sehingga tampil pada antrean pemeriksaan.
        foreach (['kondisi_poskamling', 'kerusakan', 'pengamanan'] as $key) {
            $c = config('laporan.categories')[$key];
            $service->create($c['module'], ['village_id' => $home->id, 'member_id' => $member->member_id, 'category' => $key, 'links' => $c['links'], 'title' => $c['name'].' (contoh)', 'record_date' => now()->toDateString(), 'occurred_at' => now()->toDateTimeString(), 'personnel' => 2, ...$this->point(), 'source' => 'portal', 'client_uuid' => (string) Str::uuid(), 'created_by' => $member->id, 'details' => $c['details'] + [$c['text'] => 'Uraian laporan contoh dari anggota.'] + (isset($c['people']) ? [$c['people'] => 2] : [])], [$this->photo()]);
        }

        foreach (array_slice($members[$home->id], 0, 6) as $i => $m) {
            DB::table('silisda_cards')->insert(['member_id' => $m, 'card_no' => sprintf('KTA-%d-%05d', now()->year, $i + 1), 'token' => (string) Str::uuid(), 'issued_on' => now()->toDateString(), 'valid_until' => now()->addDays($i ? 1800 : 40)->toDateString(), 'issued_by' => $users['kabupaten']->id, 'created_at' => now(), 'updated_at' => now()]);
        }
        DB::table('silisda_sequences')->insert(['name' => 'card:'.now()->year, 'value' => 6]);
        foreach (V3Controller::TEAMS as $kind => $label) {
            $team = DB::table('silisda_teams')->insertGetId(['village_id' => $home->id, 'kind' => $kind, 'label' => $label, 'created_at' => now(), 'updated_at' => now()]);
            foreach (array_splice($members[$home->id], 0, 2) as $i => $m) {
                DB::table('silisda_team_members')->insert(['team_id' => $team, 'member_id' => $m, 'position' => $i ? 'anggota' : 'kepala_regu', 'created_at' => now(), 'updated_at' => now()]);
            }
        }
        DB::table('silisda_positions')->insert(['village_id' => $home->id, 'holder_name' => 'Kepala Desa Contoh', 'title' => 'kepala_satlinmas', 'duty_area' => $home->name, 'sk_number' => 'SK/CONTOH/KEP', 'start_on' => '2025-01-01', 'created_by' => $users['kabupaten']->id, 'created_at' => now(), 'updated_at' => now()]);
        $schedule = DB::table('silisda_schedules')->insertGetId(['village_id' => $home->id, 'kind' => 'ronda', 'record_id' => $posts[$home->id], 'title' => 'Ronda contoh Sabtu', 'weekday' => 6, 'start_time' => '22:00', 'end_time' => '04:00', 'created_by' => $users['desa']->id, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('silisda_schedule_members')->insert(['schedule_id' => $schedule, 'member_id' => $member->member_id]);
        foreach ([['issued', 0, 'Pengamanan acara contoh'], ['draft', 5, 'Piket kantor contoh']] as [$status, $days, $title]) {
            $a = DB::table('silisda_assignments')->insertGetId(['village_id' => $home->id, 'title' => $title, 'duty_date' => now()->addDays($days)->toDateString(), 'start_time' => '08:00', 'end_time' => '14:00', 'location' => 'Lokasi contoh', 'instruction' => 'Arahan contoh.', 'spt_no' => 'SPT/CONTOH/'.$days, 'status' => $status, 'created_by' => $users['kabupaten']->id, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('silisda_attendance')->insert(['assignment_id' => $a, 'member_id' => $member->member_id, 'presence' => 'planned', 'recorded_by' => $users['kabupaten']->id, 'created_at' => now(), 'updated_at' => now()]);
        }
        // Penertiban contoh: satu temuan, satu lewat tenggat, satu selesai.
        $village = fn (int $i) => $villages[$i % count($villages)];
        foreach ([['temuan', 1, null], ['sp1', 24, null], ['pernyataan', 3, null], ['penertiban', 40, 'ditertibkan'], ['sp1', 60, 'patuh']] as $i => [$stage, $ago, $outcome]) {
            $on = now()->subDays($ago);
            $case = DB::table('silisda_cases')->insertGetId(['case_no' => sprintf('TTB-%d-%06d', $on->year, $i + 1), 'village_id' => $i === 1 ? $home->id : $village($i)->id, 'category' => ['pkl', 'reklame', 'kebersihan', 'bangunan', 'hewan'][$i], 'regulation' => 'Perda contoh, pasal contoh', 'subject_type' => 'perorangan',
                'subject' => Crypt::encryptString('Pihak Contoh '.($i + 1)), 'location' => 'Lokasi contoh '.($i + 1), ...array_intersect_key($this->point(), ['lat' => 1, 'lon' => 1]), 'description' => 'Uraian temuan contoh untuk pelatihan.', 'found_on' => $on->toDateString(), 'stage' => $stage, 'outcome' => $outcome,
                'closed_on' => $outcome ? $on->copy()->addDays(20)->toDateString() : null, 'served' => $outcome ? mt_rand(5, 60) : null, 'created_by' => $users['kabupaten']->id, 'created_at' => $on, 'updated_at' => $on]);
            $due = null;
            foreach (array_keys(config('trantib.stages')) as $n => $s) {
                $step = $on->copy()->addDays($n * 2);
                $due = TrantibController::due($s, $step->toDateString());
                DB::table('silisda_case_steps')->insert(['case_id' => $case, 'stage' => $s, 'step_on' => $step->toDateString(), 'due_on' => $due, 'letter_no' => $due ? 'CONTOH/'.$n : null, 'note' => 'Tahap contoh.', 'user_id' => $users['kabupaten']->id, 'created_at' => $step]);
                if ($s === $stage) {
                    break;
                }
            }
            DB::table('silisda_cases')->where('id', $case)->update(['due_on' => $outcome ? null : $due]);
        }
        DB::table('silisda_articles')->update(['published_at' => now(), 'updated_by' => $users['kabupaten']->id]);
        foreach (['activities' => 200, 'training' => 20, 'active' => 250] as $k => $t) {
            DB::table('silisda_targets')->insert(['year' => now()->year, 'metric' => $k, 'target' => $t, 'basis' => 'Sasaran contoh, bukan target resmi', 'created_by' => $users['admin']->id, 'created_at' => now(), 'updated_at' => now()]);
        }
        $asset = DB::table('silisda_records')->where('module', 'sarpras')->where('verify_status', 'terverifikasi')->where('village_id', '<>', $home->id)->orderBy('id')->first();
        if ($asset) {
            DB::table('silisda_asset_moves')->insert(['record_id' => $asset->id, 'kind' => 'mutasi', 'quantity' => 2, 'moved_on' => now()->subDays(3)->toDateString(), 'to_village_id' => $home->id, 'note' => 'Mutasi contoh', 'created_by' => $users['kabupaten']->id, 'created_at' => now(), 'updated_at' => now()]);
        }
        foreach ($users as $u) {
            DB::table('silisda_surveys')->insert(['user_id' => $u->id, 'period' => EvaluationController::period(), 'role' => $u->role, 'ease' => mt_rand(3, 5), 'speed' => mt_rand(3, 5), 'clarity' => mt_rand(2, 5), 'benefit' => mt_rand(3, 5), 'comment' => null, 'created_at' => now(), 'updated_at' => now()]);
        }
        Auth::logout();
        $this->command?->call('silisda:refresh-alerts');
        $this->command?->warn('Akun contoh: '.implode(', ', array_map(fn ($r) => $r.'@contoh.test', [...self::ACCOUNTS, 'anggota'])));
        env('SILISDA_DEMO_PASSWORD') ?: $this->command?->warn('Kata sandi contoh (hanya ditampilkan sekali): '.$password);
    }

    private function point(): array
    {
        return ['lat' => round(-3.45 + mt_rand(-900, 900) / 10000, 6), 'lon' => round(115.75 + mt_rand(-900, 900) / 10000, 6), 'loc_source' => 'data_sintetis'];
    }

    private function photo(): array
    {
        $img = imagecreatetruecolor(320, 200);
        imagefill($img, 0, 0, imagecolorallocate($img, mt_rand(60, 200), mt_rand(60, 200), mt_rand(60, 200)));
        imagestring($img, 5, 60, 90, 'CONTOH SINTETIS '.mt_rand(), imagecolorallocate($img, 255, 255, 255));
        $path = tempnam(sys_get_temp_dir(), 'demo');
        imagejpeg($img, $path, 80);
        register_shutdown_function(fn () => @unlink($path));

        return ['path' => $path, 'name' => 'contoh.jpg'];
    }
}

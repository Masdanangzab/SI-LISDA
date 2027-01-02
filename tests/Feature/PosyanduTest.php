<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\CadreImport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\Concerns\BuildsSatlinmas;
use Tests\TestCase;

class PosyanduTest extends TestCase
{
    use BuildsSatlinmas, RefreshDatabase;

    private function cadre(int $village, string $name, array $extra = []): int
    {
        return DB::table('silisda_cadres')->insertGetId($extra + ['village_id' => $village, 'name' => $name, 'gender' => 'P', 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function work(User $as, int $village, array $cadres, array $extra = []): object
    {
        return $this->report($as, $village, $extra + ['title' => 'Kegiatan kader uji', 'cadres' => $cadres, 'details' => ['jenis' => 'deteksi_dini_dan_cegah_dini', 'bidang' => 'trantibumlinmas', 'layanan' => 'Pendataan uji', 'jumlah' => 12]], 'posyandu');
    }

    private function training(User $as, int $village, array $cadres): object
    {
        return $this->report($as, $village, ['title' => 'Pelatihan kader uji', 'cadres' => $cadres, 'details' => ['jenis' => 'pelatihan', 'materi' => 'Materi uji']], 'kapasitas_kader');
    }

    private function accept(object ...$records): void
    {
        $this->actingAs($this->user('verifikator'));
        foreach ($records as $r) {
            $this->post("/laporan/$r->id/verifikasi", ['status' => 'terverifikasi', 'note' => 'Sesuai bukti.'])->assertSessionHasNoErrors();
        }
    }

    public function test_menu_carries_the_requested_name(): void
    {
        $this->region();
        $this->actingAs($this->user('desa', $this->a))->get('/posyandu')->assertOk()->assertSee('Posyandu 6 SPM Bidang Trantibumlinmas')->assertSee('Laporan kegiatan kader')->assertSee('Pengembangan kapasitas kader')->assertSee('Rekap bulanan')->assertDontSee('Dukungan Posyandu');
    }

    public function test_cadres_belong_to_a_village(): void
    {
        $this->region();
        $desa = $this->user('desa', $this->a);
        $data = ['village_id' => $this->a, 'name' => '  Kader   Uji ', 'gender' => 'P', 'phone' => '0800 1111', 'active' => 1];
        $this->actingAs($desa)->post('/posyandu/kader/simpan', $data)->assertSessionHasNoErrors()->assertRedirect();
        $c = DB::table('silisda_cadres')->first();
        $this->assertSame('Kader Uji', $c->name);
        $this->assertStringNotContainsString('0800', $c->phone);
        $this->get('/posyandu/kader')->assertOk()->assertSee('Kader Uji')->assertSee('0800 1111');
        $this->post('/posyandu/kader/simpan', $data)->assertSessionHasErrors('name');
        $this->post('/posyandu/kader/simpan', ['village_id' => $this->b] + $data)->assertNotFound();
        $pos = DB::table('silisda_posyandu')->insertGetId(['village_id' => $this->b, 'name' => 'Posyandu B', 'active' => true]);
        $this->post("/posyandu/kader/simpan/$c->id", ['posyandu_id' => $pos] + $data)->assertNotFound();
        $this->actingAs($this->user('desa', $this->b))->post("/posyandu/kader/simpan/$c->id", ['village_id' => $this->b] + $data)->assertNotFound();
        $this->get('/posyandu/kader')->assertDontSee('Kader Uji');
        $this->actingAs($this->user('auditor'))->get('/posyandu/kader')->assertOk()->assertSee('Kader Uji')->assertDontSee('0800 1111');
        $this->post('/posyandu/kader/simpan', $data)->assertForbidden();
        $this->actingAs($this->user('pimpinan'))->get('/posyandu/kader')->assertForbidden();
    }

    public function test_reports_name_their_cadres(): void
    {
        $this->region();
        $desa = $this->user('desa', $this->a);
        [$a, $a2, $off, $b] = [$this->cadre($this->a, 'Kader A'), $this->cadre($this->a, 'Kader A2'), $this->cadre($this->a, 'Kader Lama', ['active' => false]), $this->cadre($this->b, 'Kader B')];
        $post = fn (string $m, array $c) => $this->post("/modul/$m/simpan", $this->activity($this->a, ['cadres' => $c, 'details' => $m === 'posyandu' ? ['jenis' => 'lainnya', 'layanan' => 'Uji', 'jumlah' => 1] : ['jenis' => 'pelatihan', 'materi' => 'Uji']]) + ['attachments' => [$this->pdf($m.json_encode($c))]]);
        $this->actingAs($desa);
        foreach ([[], [$off], [$a, $b]] as $bad) {
            $post('posyandu', $bad)->assertSessionHasErrors('cadres');
        }
        $post('kapasitas_kader', [$b])->assertSessionHasErrors('cadres');
        $this->assertSame(0, DB::table('silisda_records')->count());
        $this->assertSame(0, DB::table('silisda_documents')->count());

        $r = $this->work($desa, $this->a, [$a, $a2]);
        $this->get("/laporan/$r->id")->assertOk()->assertSee('Kader A2');
        $this->get("/modul/posyandu/$r->id/edit")->assertOk()->assertSee('Kader A2')->assertDontSee('Kader Lama');
        $this->post("/modul/posyandu/simpan/$r->id", $this->activity($this->a, ['cadres' => [$a], 'details' => json_decode($r->details, true)]))->assertSessionHasNoErrors();
        $this->assertSame([$a], DB::table('silisda_record_cadres')->where('record_id', $r->id)->pluck('cadre_id')->all());

        // Pelatihan kabupaten memuat kader beberapa desa; operator desa hanya mengubah kadernya sendiri.
        $t = $this->training($this->user('kabupaten'), $this->a, [$a, $b]);
        $this->actingAs($desa)->get("/laporan/$t->id")->assertOk()->assertSee('Kader A (')->assertDontSee('Kader B')->assertSee('1 kader lain');
        $this->post("/modul/kapasitas_kader/simpan/$t->id", $this->activity($this->a, ['cadres' => [$a2], 'details' => json_decode($t->details, true)]))->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing([$a2, $b], DB::table('silisda_record_cadres')->where('record_id', $t->id)->pluck('cadre_id')->all());
        $this->post("/posyandu/kader/simpan/$a", ['village_id' => $this->a, 'name' => 'Kader A', 'gender' => 'P', 'active' => 0])->assertSessionHasNoErrors();
        $this->actingAs($this->user('kabupaten'))->post("/posyandu/kader/simpan/$a", ['village_id' => $this->b, 'name' => 'Kader A', 'gender' => 'P', 'active' => 1])->assertStatus(409);
    }

    public function test_monthly_recap_counts_both_kinds_per_village(): void
    {
        $this->travelTo('2031-03-20 10:00:00');
        $this->region();
        $kab = $this->user('kabupaten');
        [$a, $a2, $b] = [$this->cadre($this->a, 'Kader A'), $this->cadre($this->a, 'Kader A2'), $this->cadre($this->b, 'Kader B')];
        $one = $this->work($kab, $this->a, [$a, $a2]);
        $two = $this->work($kab, $this->a, [$a]);
        $this->work($kab, $this->b, [$b]); // masih menunggu
        $old = $this->work($kab, $this->a, [$a], ['record_date' => '2031-02-28']);
        $train = $this->training($kab, $this->a, [$a, $b]);
        $this->accept($one, $two, $old, $train);

        $d = $this->get('/posyandu/rekap?month=2031-03')->assertOk()->assertSee('Maret 2031')->viewData('summary');
        $row = collect($d)->keyBy(1);
        $this->assertSame([2, 2, 0, 2, 24, 1, 2 - 1, 'Sudah melapor'], array_slice($row['Desa UJI-1A'], 2));
        $this->assertSame([1, 0, 1, 0, 0, 1, 1, 'Menunggu verifikasi'], array_slice($row['Desa UJI-1B'], 2));
        $this->assertSame([0, 0, 0, 0, 0, 0, 0, 'Belum melapor'], array_slice($row['Desa UJI-2C'], 2));
        $total = $this->get('/posyandu/rekap?month=2031-03')->viewData('total');
        $this->assertSame([3, 2, 1, 2, 24, 1, 2, '1 sudah melapor'], array_slice($total, 2)); // satu pelatihan dua desa dihitung sekali
        $this->assertSame(1, $this->get('/posyandu/rekap?month=2031-02')->viewData('total')[3]);

        $file = $this->get('/posyandu/rekap/xlsx?month=2031-03')->assertOk()->baseResponse->getFile()->getPathname();
        $book = IOFactory::load($file);
        $this->assertSame(['Rekap desa', 'Kegiatan kader', 'Kapasitas kader', 'Per kader'], $book->getSheetNames());
        $this->assertSame('Maret 2031', substr((string) $book->getSheet(0)->getCell('A8')->getValue(), -10));
        $this->assertSame(3, $book->getSheet(1)->getHighestRow() - 10);
        $this->get('/posyandu/rekap/pdf?month=2031-03')->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($this->user('desa', $this->b));
        $r = $this->get('/posyandu/rekap?month=2031-03')->assertOk()->assertSee('Pelatihan kader uji')->assertDontSee('Kader A');
        $this->assertCount(1, $r->viewData('summary'));
        $this->get('/posyandu/rekap?month=2031-13')->assertSessionHasErrors(['month' => 'Format bulan tidak sesuai.']);
    }

    public function test_cadre_import_is_all_or_nothing(): void
    {
        $this->region();
        $file = function (array $rows) {
            $path = tempnam(sys_get_temp_dir(), 'kdr');
            $book = new Spreadsheet;
            $book->getActiveSheet()->fromArray([array_values(CadreImport::COLUMNS), ...$rows], null, 'A1', true);
            IOFactory::createWriter($book, 'Xlsx')->save($path);

            return new UploadedFile($path, 'kader.xlsx', null, null, true);
        };
        DB::table('silisda_posyandu')->insert(['village_id' => $this->a, 'name' => 'Posyandu Uji', 'active' => true]);
        $good = ['UJI-1A', 'Kader Impor', 'p', 'posyandu uji', 'SK/1', '01/02/2025', '0800 2222'];
        $this->actingAs($this->user('desa', $this->a))->get('/posyandu/kader/impor/templat')->assertOk();
        $this->post('/posyandu/kader/impor', ['apply' => 1, 'file' => $file([$good, ['UJI-1B', 'Luar', 'P', null, null, null, null], ['UJI-1A', 'KADER impor', 'L', 'Tidak Ada', null, null, null]])])->assertSessionHasNoErrors();
        $e = session('import')['errors'];
        $this->assertSame([3, 4], array_column($e, 'row'));
        $this->assertStringContainsString('di luar wilayah', $e[0]['message']);
        $this->assertStringContainsString('Daftar Posyandu', $e[1]['message']);
        $this->assertStringContainsString('baris 2', $e[1]['message']);
        $this->assertSame(0, DB::table('silisda_cadres')->count());
        $this->post('/posyandu/kader/impor', ['file' => $file([$good])]);
        $this->assertSame(0, DB::table('silisda_cadres')->count());
        $this->post('/posyandu/kader/impor', ['apply' => 1, 'file' => $file([$good])]);
        $c = DB::table('silisda_cadres')->first();
        $this->assertSame([], session('import')['errors']);
        $this->assertSame(['Kader Impor', 'P', '2025-02-01'], [$c->name, $c->gender, substr($c->since, 0, 10)]);
        $this->assertNotNull($c->posyandu_id);
        $this->assertStringNotContainsString('0800', $c->phone);
        $this->get('/posyandu/kader/impor')->assertOk()->assertSee('1 kader disimpan');
    }

    public function test_reminder_reaches_only_villages_without_reports_once(): void
    {
        $this->travelTo('2031-03-20 08:00:00');
        $this->region();
        [$a, $b] = [$this->user('desa', $this->a), $this->user('desa', $this->b)];
        $this->work($this->user('kabupaten'), $this->a, [$this->cadre($this->a, 'Kader A')]);
        $sent = fn (User $u) => DB::table('silisda_notifications')->where('user_id', $u->id)->whereNull('record_id')->count();
        $this->artisan('silisda:posyandu-reminder');
        $this->assertSame(0, $sent($b));
        $this->travelTo('2031-03-26 08:00:00');
        $this->artisan('silisda:posyandu-reminder');
        $this->artisan('silisda:posyandu-reminder');
        $this->assertSame([0, 1], [$sent($a), $sent($b)]);
        $this->travelTo('2031-04-03 08:00:00');
        $this->artisan('silisda:posyandu-reminder');
        $this->assertSame([0, 2], [$sent($a), $sent($b)]);
        $n = DB::table('silisda_notifications')->where('user_id', $b->id)->orderByDesc('id')->first();
        $this->assertStringContainsString('Maret 2031', $n->title);
        $this->actingAs($b)->get('/notifikasi/'.$n->id)->assertRedirect('/posyandu/rekap?month=2031-03');
    }

    public function test_posyandu_account_opens_only_its_menu(): void
    {
        $this->region();
        $other = $this->report($this->user('desa', $this->a), $this->a);
        $mine = $this->user('posyandu', $this->a);
        $c = $this->cadre($this->a, 'Kader A');
        $r = $this->work($mine, $this->a, [$c]);
        $doc = fn (object $x) => DB::table('silisda_documents')->where('record_id', $x->id)->value('id');
        $this->get('/')->assertRedirect('/posyandu/rekap');
        foreach (['/posyandu/rekap', '/posyandu/rekap/pdf', '/posyandu', '/posyandu/kader', '/posyandu/kader/impor', '/modul/posyandu', '/modul/kapasitas_kader/tambah', '/modul/posyandu/ekspor', "/laporan/$r->id", "/laporan/$r->id/pdf", '/notifikasi', '/akun', '/ultimate/evidence/'.$doc($r)] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/posyandu')->assertSee('Rekap bulanan')->assertDontSee('Data anggota')->assertDontSee('Ruang kendali');
        foreach (['/modul/kegiatan', '/modul/kegiatan/tambah', '/modul/kegiatan/ekspor', '/laporan', '/anggota', '/rekap', '/gis', '/gis/data', '/penertiban', '/admin', '/ultimate/evidence', '/v3/teams', '/112', '/jadwal', '/ruang-kendali/data'] as $url) {
            $this->get($url)->assertForbidden();
        }
        foreach (["/laporan/$other->id", "/laporan/$other->id/pdf", '/ultimate/evidence/'.$doc($other)] as $url) {
            $this->get($url)->assertNotFound();
        }
        $this->post('/modul/kegiatan/simpan', $this->activity($this->a))->assertForbidden();
        $this->post("/laporan/$r->id/verifikasi", ['status' => 'terverifikasi', 'note' => 'Uji sendiri.'])->assertForbidden();
        $this->post('/posyandu/simpan', ['village_id' => $this->a, 'name' => 'Posyandu Baru', 'active' => 1])->assertSessionHasNoErrors();
        $this->post('/posyandu/simpan', ['village_id' => $this->b, 'name' => 'Posyandu Lain', 'active' => 1])->assertNotFound();
        $this->actingAs($this->user('posyandu', $this->b))->get("/laporan/$r->id")->assertNotFound();
        $this->actingAs($this->user('posyandu'))->get('/posyandu')->assertForbidden();
        // Operator desa memeriksa laporan yang dikirim akun Posyandu.
        $this->actingAs($this->user('desa', $this->a))->post("/laporan/$r->id/verifikasi", ['status' => 'terverifikasi', 'note' => 'Sesuai bukti.'])->assertSessionHasNoErrors();
        $this->assertSame('terverifikasi', DB::table('silisda_records')->where('id', $r->id)->value('verify_status'));
    }

    public function test_one_posyandu_account_per_village(): void
    {
        $this->region();
        $this->actingAs($this->user('admin'));
        $this->user('desa', $this->a);
        foreach ([$this->a, $this->b, $this->c] as $i => $v) {
            DB::table('villages')->where('id', $v)->update(['code' => '99.99.2'.$i]);
        }
        $r = $this->post('/admin/akun-wilayah', ['kind' => 'posyandu', 'domain' => 'contoh.go.id'])->assertOk();
        $rows = IOFactory::load($r->baseResponse->getFile()->getPathname())->getActiveSheet()->toArray();
        $this->assertCount(3 + 3, $rows);
        $this->assertSame(3, User::where('role', 'posyandu')->where('must_change_password', true)->distinct()->count('village_id'));
        $this->post('/admin/akun-wilayah', ['kind' => 'posyandu', 'domain' => 'contoh.go.id'])->assertStatus(409);
        $this->post('/admin/akun', ['name' => 'Kedua', 'email' => 'kedua@contoh.test', 'password' => 'sandi-panjang-uji-1', 'password_confirmation' => 'sandi-panjang-uji-1', 'role' => 'posyandu', 'village_id' => $this->a])->assertSessionHasErrors('role');
    }

    public function test_all_scheduled_tasks_also_run_when_cron_only_fires_every_six_minutes(): void
    {
        $events = app(\Illuminate\Console\Scheduling\Schedule::class)->events();
        $this->assertNotEmpty($events);
        foreach ($events as $e) {
            $hits = 0;
            for ($m = 0; $m < 1440; $m += 6) {
                $hits += (new \Cron\CronExpression($e->expression))->isDue(now()->startOfDay()->addMinutes($m)) ? 1 : 0;
            }
            $this->assertGreaterThan(0, $hits, $e->expression);
        }
    }
}

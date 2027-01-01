<?php

namespace Tests\Feature;

use App\Http\Controllers\TrantibController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsSatlinmas;
use Tests\TestCase;

class TrantibTest extends TestCase
{
    use BuildsSatlinmas, RefreshDatabase;

    private function finding(int $village, array $extra = []): array
    {
        return $extra + ['village_id' => $village, 'category' => 'pkl', 'regulation' => 'Perda uji pasal 1', 'subject_type' => 'perorangan', 'subject' => 'Pihak Rahasia', 'location' => 'Lokasi uji', 'description' => 'Uraian temuan uji.', 'found_on' => now()->toDateString(), 'attachments' => [$this->pdf('temuan '.$village.json_encode($extra))]];
    }

    public function test_due_dates_follow_the_regulation(): void
    {
        $this->assertSame('2027-01-13', TrantibController::due('pernyataan', '2027-01-04')); // Senin + 7 hari kerja
        $this->assertSame('2027-01-12', TrantibController::due('pernyataan', '2027-01-01')); // Jumat, melewati dua akhir pekan
        $this->assertSame(['2027-01-04', '2027-01-03', '2027-01-02', null], array_map(fn ($s) => TrantibController::due($s, '2027-01-01'), ['sp1', 'sp2', 'sp3', 'penertiban']));
    }

    public function test_case_moves_in_order_and_hides_the_subject(): void
    {
        $this->region();
        $desa = $this->user('desa', $this->a);
        $this->actingAs($desa)->post('/penertiban', $this->finding($this->a, ['attachments' => []]))->assertSessionHasErrors('attachments');
        $this->post('/penertiban', $this->finding($this->b))->assertNotFound();
        $this->post('/penertiban', $this->finding($this->a))->assertSessionHasNoErrors()->assertRedirect();
        $c = DB::table('silisda_cases')->first();
        $this->assertStringNotContainsString('Rahasia', $c->subject);
        $this->assertSame(1, DB::table('silisda_documents')->where('case_id', $c->id)->count());
        $this->get("/penertiban/$c->id")->assertOk()->assertSee('Pihak Rahasia');
        $this->get('/penertiban')->assertOk()->assertSee($c->case_no)->assertDontSee('Pihak Rahasia');
        $step = ['stage' => 'pernyataan', 'step_on' => now()->toDateString(), 'note' => 'Pernyataan diterima.'];
        $this->post("/penertiban/$c->id/tahap", $step)->assertForbidden();

        $this->actingAs($this->user('desa', $this->b))->get("/penertiban/$c->id")->assertNotFound();
        $this->get('/penertiban')->assertDontSee($c->case_no);
        $this->actingAs($this->user('pimpinan'))->get("/penertiban/$c->id")->assertOk()->assertDontSee('Pihak Rahasia');
        $this->post('/penertiban', $this->finding($this->a))->assertForbidden();

        $this->actingAs($this->user('kabupaten'));
        $this->post("/penertiban/$c->id/tahap", ['stage' => 'sp1'] + $step)->assertStatus(409);
        $this->post("/penertiban/$c->id/tahap", $step)->assertSessionHasNoErrors();
        $this->post("/penertiban/$c->id/tahap", ['stage' => 'sp1', 'step_on' => now()->subDay()->toDateString()] + $step)->assertSessionHasErrors('step_on');
        $this->post("/penertiban/$c->id/selesai", ['outcome' => 'ditertibkan', 'closed_on' => now()->toDateString(), 'served' => 1, 'note' => 'Selesai uji.'])->assertSessionHasErrors('outcome');
        $sid = DB::table('silisda_case_steps')->where('stage', 'pernyataan')->value('id');
        $this->get("/penertiban/$c->id/surat/$sid")->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $this->travel(20)->days();
        $this->get('/penertiban?state=lewat')->assertSee($c->case_no)->assertSee('Lewat tenggat');
        $this->post("/penertiban/$c->id/selesai", ['outcome' => 'patuh', 'closed_on' => now()->toDateString(), 'served' => 12, 'note' => 'Pihak sudah patuh.'])->assertSessionHasNoErrors();
        $this->post("/penertiban/$c->id/tahap", ['stage' => 'sp1', 'step_on' => now()->toDateString()] + $step)->assertStatus(409);
        $this->get('/penertiban?state=lewat')->assertDontSee($c->case_no);
        $this->get('/capaian-layanan')->assertOk()->assertSee('Patuh')->assertSee('Kecamatan UJI-1');
    }

    public function test_service_page_counts_followups(): void
    {
        $this->region();
        $u = $this->user('kabupaten');
        $r = $this->report($u, $this->a, ['title' => 'Aduan uji', 'priority' => 'sedang', 'details' => ['jenis' => 'ketertiban', 'uraian' => 'Uraian aduan uji.']], 'aduan');
        $this->get('/capaian-layanan')->assertOk()->assertSee('0 sudah ditangani');
        $this->travel(30)->minutes();
        $this->post("/laporan/$r->id/tindak-lanjut", ['status' => 'dikoordinasikan', 'note' => 'Petugas menuju lokasi.'])->assertSessionHasNoErrors();
        $this->get('/capaian-layanan')->assertSee('1 sudah ditangani')->assertSee('30 menit');
        $this->get('/penertiban/tambah?laporan='.$r->id)->assertOk()->assertSee($r->report_no);
        $this->actingAs($this->user('desa', $this->b))->get('/penertiban/tambah?laporan='.$r->id)->assertNotFound();
        $this->get('/capaian-layanan')->assertOk()->assertDontSee('Ketertiban</span>', false);
    }

    public function test_only_published_articles_are_public(): void
    {
        $data = ['title' => 'Materi uji warga', 'category' => 'keamanan', 'summary' => 'Ringkasan materi uji.', 'body' => "Paragraf satu <script>alert(1)</script> uji.\n\n- butir satu\n- butir dua", 'publish' => 0];
        $this->actingAs($this->user('verifikator'))->post('/materi-edukasi/simpan', $data)->assertForbidden();
        $this->actingAs($this->user('kabupaten'))->post('/materi-edukasi/simpan', $data)->assertRedirect('/materi-edukasi');
        $id = DB::table('silisda_articles')->value('id');
        auth()->logout();
        $this->get('/edukasi/materi-uji-warga')->assertNotFound();
        $this->get('/')->assertOk()->assertDontSee('Materi uji warga');
        $this->actingAs($this->user('kabupaten'))->post("/materi-edukasi/simpan/$id", ['publish' => 1] + $data)->assertSessionHasNoErrors();
        auth()->logout();
        $this->get('/')->assertOk()->assertSee('Materi uji warga');
        $this->get('/edukasi/materi-uji-warga')->assertOk()->assertSee('<li>butir satu</li>', false)->assertDontSee('<script>alert(1)', false);
    }
}

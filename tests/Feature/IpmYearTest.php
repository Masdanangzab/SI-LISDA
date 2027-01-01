<?php

namespace Tests\Feature;

use App\Support\Ipm;
use Database\Seeders\IpmSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsSatlinmas;
use Tests\TestCase;

/** IPM dipakai untuk tahun berapa pun, dan perubahan satu tahun tidak menyentuh tahun lain. */
class IpmYearTest extends TestCase
{
    use BuildsSatlinmas, RefreshDatabase;

    public function test_each_assessment_is_separate_and_shows_no_year(): void
    {
        $this->travelTo('2031-03-10 09:00:00');
        $this->actingAs($this->user('kabupaten'));
        $this->get('/ipm')->assertOk()->assertSee('Belum ada penilaian');
        $this->post('/ipm/baru')->assertRedirect();
        $first = DB::table('silisda_ipm_reports')->value('id');
        $this->get('/ipm')->assertRedirect("/ipm/$first");
        $this->get('/')->assertOk()->assertSee('IPM Satlinmas')->assertDontSee('IPM 2031');
        $this->post("/ipm/$first/scale", ['likert_max' => 5, 'likert_source' => 'Petunjuk uji'])->assertSessionHasNoErrors();
        $this->post("/ipm/$first/answer/A1", ['answer' => 'ada', 'likert' => 4])->assertSessionHasNoErrors();
        $this->post('/ipm/baru')->assertStatus(409);
        // Tahun tidak ditulis pada halaman maupun berkas ekspor; hanya tanggal kegiatan pada riwayat yang memuatnya.
        $html = $this->get("/ipm/$first")->assertOk()->assertDontSee('Mulai penilaian baru')->getContent();
        $this->assertStringNotContainsString('2031', preg_replace('/<section id="audit">.*/s', '', $html));
        $this->assertStringNotContainsString('2031', $this->get("/ipm/$first/export")->streamedContent());

        $this->travelTo('2032-01-05 09:00:00');
        $this->get("/ipm/$first")->assertSee('Mulai penilaian baru');
        $this->actingAs($this->user('pimpinan'))->post('/ipm/baru')->assertForbidden();
        $this->actingAs($this->user('kabupaten'))->post('/ipm/baru')->assertRedirect();
        $new = DB::table('silisda_ipm_reports')->orderByDesc('id')->first();
        $this->assertSame([5, 2032], [(int) $new->likert_max, (int) $new->year]);
        $this->assertSame(0, DB::table('silisda_ipm_answers')->where('report_id', $new->id)->count());
        $this->get('/ipm')->assertRedirect("/ipm/$new->id");
        $this->get("/ipm/$new->id")->assertOk()->assertSee('Perbandingan penilaian')->assertSee('Ke-2');
        $this->get("/ipm/$first")->assertSee('dari arsip');
        $this->get('/ipm/99999')->assertNotFound();
    }

    public function test_instrument_changes_only_touch_one_assessment(): void
    {
        $this->seed(IpmSeeder::class);
        $year = (int) now()->year;
        $this->actingAs($this->user('kabupaten'));
        $this->travelTo(now()->addYear());
        $this->post('/ipm/baru')->assertRedirect();
        $id = DB::table('silisda_ipm_reports')->max('id');
        $form = fn () => ['versi' => 'Petunjuk baru', 'sumber' => 'Dokumen uji', 'target' => 81.5, 'g' => array_map(fn ($g) => ['nama' => $g['nama'], 'dimensi' => $g['dimensi'], 'bobot' => $g['bobot'] / 1000, 'i' => array_map(fn ($i) => ['t' => $i[1], 'w' => $i[0] / 1000], $g['indikator'])], config('ipm.kelompok'))];
        $url = '/ipm/'.$id.'/instrumen';
        $this->get($url)->assertOk();

        $bad = $form();
        $bad['g']['A']['bobot'] = 0.5;
        $this->post($url, $bad)->assertSessionHasErrors('g');

        $ok = $form();
        $ok['g']['A']['i']['A1']['w'] -= 0.05;
        $ok['g']['A']['i']['baru1'] = ['t' => 'Indikator tambahan', 'w' => 0.05];
        $this->post($url, $ok)->assertSessionHasNoErrors();
        $before = Ipm::indicators(config('ipm'));
        $after = Ipm::indicators(Ipm::forYear($year + 1));
        $this->assertCount(count($before) + 1, $after);
        $this->assertSame($before, Ipm::indicators(Ipm::forYear($year)));
        $this->get('/ipm/'.$id)->assertSee('Indikator tambahan')->assertSee('81,5');

        $this->post('/ipm/'.$id.'/answer/A1', ['answer' => 'ada'])->assertSessionHasNoErrors();
        $gone = $form();
        $gone['g']['A']['i']['A1']['t'] = '';
        $gone['g']['A']['i']['A2']['w'] += $before['A1']['weight'] / 1000;
        $this->post($url, $gone)->assertSessionHasErrors('g');

        DB::table('silisda_ipm_reports')->where('year', $year + 1)->update(['status' => 'verified']);
        $this->get($url)->assertStatus(409);
        $this->post($url, $form())->assertStatus(409);
    }
}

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

    public function test_each_year_has_its_own_report(): void
    {
        $this->travelTo('2031-03-10 09:00:00');
        $this->actingAs($this->user('kabupaten'));
        $this->get('/ipm')->assertOk()->assertSee('Belum ada tahun yang dibuka');
        $this->post('/ipm/buka-tahun', ['year' => 2031])->assertRedirect('/ipm/2031');
        $this->get('/ipm')->assertRedirect('/ipm/2031');
        $this->get('/')->assertOk()->assertSee('IPM 2031');
        $this->post('/ipm/2031/scale', ['likert_max' => 5, 'likert_source' => 'Petunjuk uji'])->assertSessionHasNoErrors();
        $this->post('/ipm/2031/answer/A1', ['answer' => 'ada', 'likert' => 4])->assertSessionHasNoErrors();
        $this->travelTo('2032-01-05 09:00:00');
        $this->get('/ipm')->assertRedirect('/ipm/2031');
        $this->post('/ipm/buka-tahun', ['year' => 2031])->assertStatus(409);
        $this->post('/ipm/buka-tahun', ['year' => 2035])->assertSessionHasErrors('year');
        $this->post('/ipm/buka-tahun', ['year' => 2032])->assertRedirect('/ipm/2032');
        $new = DB::table('silisda_ipm_reports')->where('year', 2032)->first();
        $this->assertSame(5, (int) $new->likert_max);
        $this->assertSame(0, DB::table('silisda_ipm_answers')->where('report_id', $new->id)->count());
        $this->get('/ipm/2032')->assertOk()->assertSee('IPM Satlinmas 2032')->assertSee('Perbandingan antartahun')->assertDontSee('2026');
        $this->get('/ipm/2030')->assertNotFound();
        $this->actingAs($this->user('pimpinan'))->post('/ipm/buka-tahun', ['year' => 2033])->assertForbidden();
    }

    public function test_instrument_changes_only_touch_one_year(): void
    {
        $this->seed(IpmSeeder::class);
        $year = (int) now()->year;
        $this->actingAs($this->user('kabupaten'));
        $this->post('/ipm/buka-tahun', ['year' => $year + 1])->assertRedirect();
        $form = fn () => ['versi' => 'Petunjuk baru', 'sumber' => 'Dokumen uji', 'target' => 81.5, 'g' => array_map(fn ($g) => ['nama' => $g['nama'], 'dimensi' => $g['dimensi'], 'bobot' => $g['bobot'] / 1000, 'i' => array_map(fn ($i) => ['t' => $i[1], 'w' => $i[0] / 1000], $g['indikator'])], config('ipm.kelompok'))];
        $url = '/ipm/'.($year + 1).'/instrumen';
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
        $this->get('/ipm/'.($year + 1))->assertSee('Indikator tambahan')->assertSee('81,5');

        $this->post('/ipm/'.($year + 1).'/answer/A1', ['answer' => 'ada'])->assertSessionHasNoErrors();
        $gone = $form();
        $gone['g']['A']['i']['A1']['t'] = '';
        $gone['g']['A']['i']['A2']['w'] += $before['A1']['weight'] / 1000;
        $this->post($url, $gone)->assertSessionHasErrors('g');

        DB::table('silisda_ipm_reports')->where('year', $year + 1)->update(['status' => 'verified']);
        $this->get($url)->assertStatus(409);
        $this->post($url, $form())->assertStatus(409);
    }
}

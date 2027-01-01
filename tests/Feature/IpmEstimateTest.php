<?php

namespace Tests\Feature;

use App\Support\Ipm;
use Database\Seeders\IpmSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsSatlinmas;
use Tests\TestCase;

class IpmEstimateTest extends TestCase
{
    use BuildsSatlinmas, RefreshDatabase;

    public function test_estimate_needs_official_scale_and_all_scores(): void
    {
        $this->seed(IpmSeeder::class);
        $this->actingAs($this->user('kabupaten'));
        $this->get('/ipm/'.DB::table('silisda_ipm_reports')->value('id'))->assertSee('Skala Likert belum ditetapkan');
        $this->post('/ipm/'.DB::table('silisda_ipm_reports')->value('id').'/answer/A1', ['answer' => 'ada', 'likert' => 3])->assertSessionHasErrors('likert');
        $this->post('/ipm/'.DB::table('silisda_ipm_reports')->value('id').'/scale', ['likert_max' => 5])->assertSessionHasErrors('likert_source');
        $this->post('/ipm/'.DB::table('silisda_ipm_reports')->value('id').'/scale', ['likert_max' => 5, 'likert_source' => 'Petunjuk uji'])->assertSessionHasNoErrors();
        $this->post('/ipm/'.DB::table('silisda_ipm_reports')->value('id').'/answer/A1', ['answer' => 'ada', 'likert' => 5.5])->assertSessionHasErrors('likert');
        foreach (array_keys(Ipm::indicators(config('ipm'))) as $code) {
            $this->get('/ipm/'.DB::table('silisda_ipm_reports')->value('id'))->assertDontSee('belum disahkan Kemendagri');
            $this->post('/ipm/'.DB::table('silisda_ipm_reports')->value('id').'/answer/'.$code, ['answer' => 'ada', 'likert' => 4])->assertSessionHasNoErrors();
        }
        $this->get('/ipm/'.DB::table('silisda_ipm_reports')->value('id'))->assertSee('80,02')->assertSee('belum disahkan Kemendagri');
        $this->post('/ipm/'.DB::table('silisda_ipm_reports')->value('id').'/scale', ['likert_max' => 3, 'likert_source' => 'Petunjuk uji'])->assertSessionHasErrors('likert_max');
        $this->assertSame(5, (int) DB::table('silisda_ipm_reports')->value('likert_max'));
        $this->actingAs($this->user('pimpinan'))->post('/ipm/'.DB::table('silisda_ipm_reports')->value('id').'/scale', ['likert_max' => 7, 'likert_source' => 'Petunjuk uji'])->assertForbidden();
    }
}

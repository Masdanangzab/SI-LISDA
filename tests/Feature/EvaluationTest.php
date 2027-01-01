<?php

namespace Tests\Feature;

use App\Http\Controllers\EvaluationController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsSatlinmas;
use Tests\TestCase;

class EvaluationTest extends TestCase
{
    use BuildsSatlinmas, RefreshDatabase;

    public function test_training_scores_are_scoped_and_validated(): void
    {
        $this->region();
        $m = $this->member($this->a);
        $u = $this->user('desa', $this->a);
        $r = $this->report($u, $this->a, ['details' => ['jenis' => 'pelatihan', 'peserta' => 1, 'penyelenggara' => 'Uji']], 'kapasitas');
        $this->post("/laporan/$r->id/peserta", ['members' => [$m], 'presence' => 'hadir'])->assertSessionHasNoErrors();
        $p = DB::table('silisda_participants')->value('id');
        $this->post("/laporan/$r->id/peserta/$p/nilai", ['score_before' => 40, 'score_after' => 101])->assertSessionHasErrors('score_after');
        $this->post("/laporan/$r->id/peserta/$p/nilai", ['score_before' => 40, 'score_after' => 80])->assertSessionHasNoErrors();
        $this->get("/laporan/$r->id")->assertSee('40 ke 80');
        $this->actingAs($this->user('desa', $this->b))->post("/laporan/$r->id/peserta/$p/nilai", ['score_before' => 1, 'score_after' => 1])->assertNotFound();
        $this->actingAs($this->user('verifikator'))->post("/laporan/$r->id/verifikasi", ['status' => 'terverifikasi', 'note' => 'Sesuai']);
        $this->get('/pemerataan-pelatihan')->assertSee('40,0 ke 80,0');
    }

    public function test_asset_transfer_moves_stock_between_villages(): void
    {
        $this->region();
        $county = $this->user('kabupaten');
        $r = $this->report($county, $this->a, ['details' => ['jenis' => 'Rompi', 'kategori' => 'rompi', 'jumlah' => 10, 'kondisi' => 'baik', 'sumber' => 'pengadaan']], 'sarpras');
        $this->actingAs($this->user('verifikator'))->post("/laporan/$r->id/verifikasi", ['status' => 'terverifikasi', 'note' => 'Sesuai']);
        $this->actingAs($county)->post("/laporan/$r->id/barang", ['kind' => 'mutasi', 'quantity' => 4, 'moved_on' => now()->toDateString(), 'to_village_id' => $this->b])->assertSessionHasNoErrors();
        $this->post("/laporan/$r->id/barang", ['kind' => 'mutasi', 'quantity' => 7, 'moved_on' => now()->toDateString(), 'to_village_id' => $this->b])->assertStatus(422);
        $rows = fn () => collect($this->get('/persediaan-sarana')->assertOk()->viewData('rows'))->mapWithKeys(fn ($x) => [$x['village'] => $x['own'] - $x['out'] + $x['in']])->all();
        $this->assertSame(['Desa UJI-1A' => 6, 'Desa UJI-1B' => 4], $rows());
        $this->actingAs($this->user('desa', $this->b));
        $this->assertSame(['Desa UJI-1B' => 4], $rows());
    }

    public function test_survey_is_one_per_quarter_and_hides_small_groups(): void
    {
        $this->region();
        $answer = ['ease' => 4, 'speed' => 4, 'clarity' => 4, 'benefit' => 4];
        $this->actingAs($this->memberUser($this->member($this->a)))->get('/survei')->assertOk();
        $this->post('/survei', $answer + ['comment' => 'Saran rahasia']);
        $this->post('/survei', ['benefit' => 5] + $answer + ['comment' => 'Saran rahasia']);
        $this->assertDatabaseCount('silisda_surveys', 1);
        $this->get('/survei/hasil')->assertForbidden();
        $this->actingAs($this->user('pimpinan'))->get('/survei/hasil')->assertSee('nilai ditampilkan setelah 5 responden')->assertDontSee('Saran rahasia');
        foreach (['admin', 'kabupaten', 'auditor', 'verifikator'] as $role) {
            $this->actingAs($this->user($role))->post('/survei', $answer)->assertSessionHasNoErrors();
        }
        $this->get('/survei/hasil')->assertSee('Saran rahasia')->assertSee('4,20');
        $this->assertMatchesRegularExpression('/^\d{4}-T[1-4]$/', EvaluationController::period());
    }
}

<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class IpmRecoveryTest extends TestCase {
 use RefreshDatabase;
 public function test_missing_evidence_can_be_replaced_without_deleting_history():void {
  $this->seed(\Database\Seeders\IpmSeeder::class);
  $r=DB::table('silisda_ipm_reports')->first();
  $code=array_key_first(\App\Support\Ipm::indicators(json_decode($r->instrument_snapshot,true)));
  DB::table('silisda_ipm_answers')->insert(['report_id'=>$r->id,'indicator'=>$code,'answer'=>'ada']);
  $old=DB::table('silisda_ipm_evidence')->insertGetId(['report_id'=>$r->id,'indicator'=>$code,'path'=>'test-missing/'.\Illuminate\Support\Str::uuid().'.pdf','original_name'=>'old.pdf','mime'=>'application/pdf','bytes'=>20,'uploaded_by'=>'test']);
  $admin=User::factory()->create(['role'=>'admin','active'=>true]);
  $verifier=User::factory()->create(['role'=>'verifikator','active'=>true]);
  $url=route('silisda.ipm.replace',[$r->year,$code,$old]);
  $data=fn()=>['reason'=>'Dokumen lama tidak tersedia','evidence'=>UploadedFile::fake()->createWithContent('new.pdf',"%PDF-1.4\nsynthetic\n%%EOF\n")];
  $this->actingAs($verifier)->post($url,$data())->assertForbidden();
  $this->actingAs($admin)->post($url,$data())->assertRedirect(route('silisda.ipm.index',$r->year));
  $archived=DB::table('silisda_ipm_evidence')->find($old);
  $this->assertNotNull($archived->superseded_at);
  $new=DB::table('silisda_ipm_evidence')->find($archived->replacement_id);
  try {
   $this->assertNotNull($new);$this->assertNull($new->superseded_at);
   $this->assertDatabaseCount('silisda_ipm_evidence',2);
   $this->assertDatabaseHas('silisda_ipm_audit',['action'=>'evidence_replaced']);
   $this->post($url,$data())->assertNotFound();
   $this->get(route('silisda.ipm.download',[$r->year,$old]))->assertNotFound();
   $this->post(route('silisda.ipm.replace',[$r->year,$code,$new->id]),$data())->assertStatus(409);
  } finally {if($new) \Illuminate\Support\Facades\Storage::build(['driver'=>'local','root'=>storage_path('app/ipm-private')])->delete($new->path);}
 }
}

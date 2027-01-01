<?php
namespace Tests\Feature;
use App\Models\User;
use App\Support\IksRubric;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;
class V3AccessTest extends TestCase {
 use RefreshDatabase;
 private function villages():array{$d=DB::table('districts')->insertGetId(['code'=>'TEST','name'=>'Uji']);return [DB::table('villages')->insertGetId(['district_id'=>$d,'code'=>'TEST-A','name'=>'WILAYAH_SENDIRI','type'=>'desa']),DB::table('villages')->insertGetId(['district_id'=>$d,'code'=>'TEST-B','name'=>'WILAYAH_LAIN','type'=>'desa'])];}
 private function measures():array{$m=[];foreach(IksRubric::METRICS as $k=>$metric)$m[$k]=['numerator'=>1,'denominator'=>2,'source'=>'Bukti sintetis'];return $m;}
 public function test_scoped_pilot_and_review():void{Storage::fake('local');[$a,$b]=$this->villages();$u=User::factory()->create(['role'=>'desa','active'=>true,'village_id'=>$a]);$verifier=User::factory()->create(['role'=>'verifikator','active'=>true]);$month=now('Asia/Makassar')->subMonthNoOverflow()->format('Y-m');$this->actingAs($u)->get('/v3/iks')->assertOk()->assertSee('WILAYAH_SENDIRI')->assertDontSee('WILAYAH_LAIN');$payload=['month'=>$month,'village_id'=>$b,'measures'=>$this->measures(),'attachments'=>[UploadedFile::fake()->createWithContent('iks.pdf',"%PDF-1.4\nIKS test\n%%EOF")]];$this->post('/v3/iks',$payload)->assertNotFound();$payload['village_id']=$a;$this->post('/v3/iks',$payload)->assertRedirect();$id=DB::table('silisda_iks_reviews')->value('id');$this->post('/v3/iks/'.$id.'/review',['status'=>'accepted','note'=>'uji'])->assertForbidden();$this->actingAs($verifier)->post('/v3/iks/'.$id.'/review',['status'=>'accepted','note'=>'uji'])->assertRedirect();$this->assertDatabaseHas('silisda_iks_reviews',['id'=>$id,'status'=>'accepted']);$payload['attachments']=[UploadedFile::fake()->createWithContent('iks2.pdf',"%PDF-1.4\nIKS test 2\n%%EOF")];$this->actingAs($u)->post('/v3/iks',$payload)->assertStatus(409);}
 public function test_ai_restricted_and_disabled():void{[$a,$b]=$this->villages();$u=User::factory()->create(['role'=>'desa','active'=>true,'village_id'=>$a]);$this->actingAs($u)->get('/v3/ai')->assertForbidden();$admin=User::factory()->create(['role'=>'admin','active'=>true]);config(['silisda_v3.ai_enabled'=>false]);$this->actingAs($admin)->post('/v3/ai',['topic'=>'pembinaan','consent'=>'1'])->assertStatus(503);}
 public function test_ai_uses_sanitized_payload():void{$this->villages();$admin=User::factory()->create(['role'=>'admin','active'=>true]);config(['silisda_v3.ai_enabled'=>true,'silisda_v3.ai_key'=>'test-key','silisda_v3.ai_model'=>'test-model']);Http::fake(['https://api.openai.com/v1/responses'=>Http::response(['output'=>[['type'=>'message','content'=>[['type'=>'output_text','text'=>'Rekomendasi sintetis']]]]],200)]);$this->actingAs($admin)->post('/v3/ai',['topic'=>'pembinaan','consent'=>'1'])->assertOk()->assertSee('Rekomendasi sintetis');Http::assertSent(fn($r)=>$r['store']===false&&!str_contains($r['input'],'WILAYAH_SENDIRI'));}
 public function test_teams_and_alerts_scoped():void{[$a,$b]=$this->villages();$u=User::factory()->create(['role'=>'desa','active'=>true,'village_id'=>$a]);$this->artisan('silisda:refresh-alerts')->assertSuccessful();$this->actingAs($u)->get('/v3/alerts')->assertOk()->assertSee('WILAYAH_SENDIRI')->assertDontSee('WILAYAH_LAIN');$this->get('/v3/teams?village='.$b)->assertNotFound();$this->post('/v3/teams',['village_id'=>$b,'member_id'=>1,'kind'=>'pengamanan','position'=>'anggota'])->assertNotFound();}
}

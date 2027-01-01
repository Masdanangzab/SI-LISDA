<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class UltimateAccessTest extends TestCase {
 use RefreshDatabase;
 public function test_command_and_iks_scope_and_county_only_features():void{
 $d=DB::table('districts')->insertGetId(['code'=>'TEST','name'=>'Uji']);$a=DB::table('villages')->insertGetId(['district_id'=>$d,'code'=>'A','name'=>'SENDIRI','type'=>'desa']);$b=DB::table('villages')->insertGetId(['district_id'=>$d,'code'=>'B','name'=>'RAHASIA','type'=>'desa']);$u=User::factory()->create(['role'=>'desa','active'=>true,'village_id'=>$a]);$this->actingAs($u)->get('/ultimate/command')->assertOk()->assertSee('SENDIRI')->assertDontSee('RAHASIA');$this->get('/ultimate/iks')->assertOk()->assertDontSee('RAHASIA');$this->get('/ultimate/innovation')->assertForbidden();$this->get('/ultimate/public-queue')->assertForbidden();$this->post('/ultimate/assignments',['village_id'=>$b,'title'=>'Uji','duty_date'=>'2026-12-10','location'=>'Uji'])->assertNotFound();
 }
 public function test_public_intake_disabled_by_default():void{config(['ultimate.public_intake'=>false]);$this->get('/layanan-masyarakat')->assertNotFound();}
 public function test_out_of_scope_download_is_denied():void{$d=DB::table('districts')->insertGetId(['code'=>'TEST','name'=>'Uji']);$a=DB::table('villages')->insertGetId(['district_id'=>$d,'code'=>'A','name'=>'A','type'=>'desa']);$b=DB::table('villages')->insertGetId(['district_id'=>$d,'code'=>'B','name'=>'B','type'=>'desa']);$u=User::factory()->create(['role'=>'desa','active'=>true,'village_id'=>$a]);$id=DB::table('silisda_documents')->insertGetId(['village_id'=>$b,'created_by'=>$u->id,'year'=>2026,'title'=>'Uji','category'=>'sk','path'=>'test.pdf','sha256'=>str_repeat('a',64),'bytes'=>1]);$this->actingAs($u)->get('/ultimate/evidence/'.$id)->assertNotFound();$this->post('/ultimate/evidence/'.$id.'/review',['status'=>'accepted','note'=>'Uji'])->assertForbidden();}
}

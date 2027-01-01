<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class SilisdaQualityTest extends TestCase {
 use RefreshDatabase;
 public function test_quality_respects_village_scope():void {
  $d=DB::table('districts')->insertGetId(['code'=>'TEST-D','name'=>'Uji']);
  $a=DB::table('villages')->insertGetId(['district_id'=>$d,'code'=>'TEST-A','name'=>'DESA-SENDIRI','type'=>'desa']);
  $b=DB::table('villages')->insertGetId(['district_id'=>$d,'code'=>'TEST-B','name'=>'DESA-RAHASIA','type'=>'desa']);
  DB::table('silisda_records')->insert(['village_id'=>$b,'module'=>'aduan','title'=>'Uji','record_date'=>'2026-12-01','details'=>json_encode(['verifikasi'=>'menunggu'])]);
  $u=User::factory()->create(['role'=>'desa','active'=>true,'village_id'=>$a]);
  $this->actingAs($u)->get('/kualitas-data?month=2026-12')->assertOk()->assertSee('DESA-SENDIRI')->assertDontSee('DESA-RAHASIA')->assertViewHas('metrics',fn($m)=>$m['pending_complaint']===0&&$m['no_activity_reports']===1);
 }
}

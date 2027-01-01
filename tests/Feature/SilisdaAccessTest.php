<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class SilisdaAccessTest extends TestCase {
 use RefreshDatabase;
 public function test_village_scope_and_ipm_deny():void{
  $d=DB::table('districts')->insertGetId(['code'=>'TEST-D','name'=>'Wilayah Uji']);
  $a=DB::table('villages')->insertGetId(['district_id'=>$d,'code'=>'TEST-A','name'=>'A Uji','type'=>'desa']);$b=DB::table('villages')->insertGetId(['district_id'=>$d,'code'=>'TEST-B','name'=>'B Uji','type'=>'desa']);
  $record=DB::table('silisda_records')->insertGetId(['village_id'=>$b,'module'=>'kegiatan','title'=>'REKAMAN-WILAYAH-LAIN','record_date'=>'2026-01-01','details'=>json_encode(['jenis'=>'patroli','peserta'=>1])]);
  $u=User::factory()->create(['role'=>'desa','active'=>true,'village_id'=>$a]);
  $this->actingAs($u)->get('/modul/kegiatan')->assertOk()->assertDontSee('REKAMAN-WILAYAH-LAIN');
  $this->get('/modul/kegiatan/'.$record.'/edit')->assertNotFound();$this->get('/kegiatan/'.$record.'/pdf')->assertNotFound();$this->post('/modul/kegiatan/'.$record.'/arsip')->assertNotFound();$this->get('/ipm/'.now()->year)->assertForbidden();$this->get('/admin')->assertForbidden();
 }
 public function test_inactive_user_denied():void{$u=User::factory()->create(['role'=>'kabupaten','active'=>false]);$this->actingAs($u)->get('/')->assertForbidden();$this->get('/ipm/'.now()->year)->assertForbidden();}
 public function test_ipm_master_visible_and_read_only_reviewer():void{$this->seed(\Database\Seeders\IpmSeeder::class);$u=User::factory()->create(['role'=>'verifikator','active'=>true]);$this->actingAs($u)->get('/ipm/'.($id=DB::table('silisda_ipm_reports')->value('id')))->assertOk()->assertSee('A1')->assertSee('E2');$this->post('/ipm/'.$id.'/answer/A1',['answer'=>'ada'])->assertForbidden();}
}

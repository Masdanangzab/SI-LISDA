<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class SilisdaV11Test extends TestCase {
 use RefreshDatabase;
 private function fixture():array{$d=DB::table('districts')->insertGetId(['code'=>'TEST-D','name'=>'Wilayah Uji']);$a=DB::table('villages')->insertGetId(['district_id'=>$d,'code'=>'TEST-A','name'=>'A Uji','type'=>'desa']);$b=DB::table('villages')->insertGetId(['district_id'=>$d,'code'=>'TEST-B','name'=>'B Uji','type'=>'desa']);return [$a,$b];}
 public function test_duplicate_nik_across_villages_even_inactive():void{[$a,$b]=$this->fixture();$u=User::factory()->create(['role'=>'kabupaten','active'=>true]);$this->actingAs($u);$data=['village_id'=>$a,'name'=>'Data Sintetis','nik'=>'0000000000000001','gender'=>'L','active'=>0];$this->post('/anggota/simpan',$data)->assertRedirect(route('members.show',DB::table('members')->value('id')));$data['village_id']=$b;$this->post('/anggota/simpan',$data)->assertSessionHasErrors('nik');$this->assertDatabaseCount('members',1);}
 public function test_112_and_map_routes():void{[$a,$b]=$this->fixture();$u=User::factory()->create(['role'=>'desa','active'=>true,'village_id'=>$a]);$this->actingAs($u)->get('/112')->assertOk()->assertSee('tel:112',false);foreach(['gangguan','keaktifan','poskamling'] as $layer)$this->get('/gis/'.$layer)->assertOk()->assertSee('A Uji')->assertDontSee('B Uji');}
 public function test_local_operator_cannot_verify_complaint():void{[$a,$b]=$this->fixture();$u=User::factory()->create(['role'=>'desa','active'=>true,'village_id'=>$a]);$this->actingAs($u)->post('/modul/aduan/simpan',['village_id'=>$a,'title'=>'Aduan sintetis','record_date'=>'2026-01-01','details'=>['jenis'=>'ketertiban','uraian'=>'Uji','verifikasi'=>'terverifikasi']])->assertRedirect(route('reports.show',DB::table('silisda_records')->value('id')));$row=DB::table('silisda_records')->where('module','aduan')->first();$this->assertSame('menunggu',json_decode($row->details,true)['verifikasi']);}
}

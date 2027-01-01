<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class MemberPrivacyTest extends TestCase {
 use RefreshDatabase;
 private function villages(): array {
  $d=DB::table('districts')->insertGetId(['code'=>'TEST-D','name'=>'Kecamatan sintetis']);
  return array_map(fn($c)=>DB::table('villages')->insertGetId(['district_id'=>$d,'code'=>'TEST-'.$c,'name'=>'Desa sintetis '.$c,'type'=>'desa']),['A','B']);
 }
 private function payload(int $v): array {
  return ['village_id'=>$v,'name'=>'IDENTITAS-SINTETIS','nik'=>'0000000000000001','gender'=>'L','active'=>1,'address'=>'ALAMAT-SINTETIS','phone'=>'000000'];
 }
 public function test_nik_encrypted_and_unique_across_villages(): void {
  [$a,$b]=$this->villages();
  $this->actingAs(User::factory()->create(['role'=>'desa','active'=>true,'village_id'=>$a]));
  $this->post('/anggota/simpan',$this->payload($a))->assertRedirect(route('members.show',DB::table('members')->value('id')));
  $row=DB::table('members')->sole();
  $this->assertNotSame($this->payload($a)['nik'],$row->nik);
  $this->assertSame($this->payload($a)['nik'],Crypt::decryptString($row->nik));
  $this->assertNotSame('ALAMAT-SINTETIS',$row->address);
  // Change configuration only: tests independence of the index, not ciphertext rotation.
  config(['app.key'=>'base64:'.base64_encode(str_repeat('z',32))]);
  $this->assertSame($row->nik_hash, \App\Support\NikIndex::digest($this->payload($a)['nik'], \App\Support\NikIndex::configuredKey()));
  $this->actingAs(User::factory()->create(['role'=>'desa','active'=>true,'village_id'=>$b]));
  $this->post('/anggota/simpan',$this->payload($b))->assertSessionHasErrors('nik');
  $this->assertDatabaseCount('members',1);
  $this->get('/anggota/'.$row->id.'/edit')->assertNotFound();
  $this->get('/anggota/'.$row->id.'/kta')->assertNotFound();
  $this->post('/anggota/simpan/'.$row->id,$this->payload($b))->assertNotFound();
 }
 public function test_public_qr_only_discloses_status(): void {
  [$a]=$this->villages();
  $this->actingAs(User::factory()->create(['role'=>'desa','active'=>true,'village_id'=>$a]));
  $this->post('/anggota/simpan',$this->payload($a))->assertRedirect(route('members.show',DB::table('members')->value('id')));
  $row=DB::table('members')->sole();
  $this->post('/logout');
  $url='/kta/verifikasi/'.$row->card_token;
  $this->get($url)->assertOk()->assertSee('anggota tercatat aktif')->assertDontSee('IDENTITAS-SINTETIS')->assertDontSee('0000000000000001')->assertDontSee('ALAMAT-SINTETIS')->assertHeader('X-Robots-Tag','noindex, nofollow');
  DB::table('members')->where('id',$row->id)->update(['active'=>false]);
  $this->get($url)->assertOk()->assertSee('KTA tidak berlaku');
  $this->get('/kta/verifikasi/00000000-0000-4000-8000-000000000000')->assertOk()->assertSee('KTA tidak dikenal');
 }
}

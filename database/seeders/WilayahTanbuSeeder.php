<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Support\WilayahTanbu;
class WilayahTanbuSeeder extends Seeder {
 public function run():void {
  $file=base_path('templates/wilayah_157_kemendagri_2025.csv');
  $f=fopen($file,'r');if(!$f)throw new \RuntimeException('Master wilayah tidak ditemukan.');
  $head=fgetcsv($f,0,',','"','');$rows=[];while(($row=fgetcsv($f,0,',','"',''))!==false)$rows[]=$row;fclose($f);
  if($head!==['kode_kecamatan','nama_kecamatan','kode_desa','nama_desa','jenis']||WilayahTanbu::check($rows,json_decode(file_get_contents(base_path('templates/referensi_wilayah_157.json')),true,512,JSON_THROW_ON_ERROR)))throw new \RuntimeException('Master wilayah tidak valid.');
  DB::transaction(function()use($rows,$file){
   if(DB::table('districts')->exists()||DB::table('villages')->exists()){
    if(DB::table('silisda_wilayah_imports')->where('sha256',hash_file('sha256',$file))->exists()){ $this->command?->info('Snapshot pernah dimuat; koreksi admin dipertahankan.');return; }
    throw new \RuntimeException('Database wilayah sudah berisi data; rekonsiliasi manual agar ID lama tetap utuh.');
   }
   $ids=[];foreach($rows as [$dc,$dn,$vc,$vn,$type]){if(!isset($ids[$dc]))$ids[$dc]=DB::table('districts')->insertGetId(['code'=>$dc,'name'=>$dn,'created_at'=>now(),'updated_at'=>now()]);DB::table('villages')->insert(['district_id'=>$ids[$dc],'code'=>$vc,'name'=>$vn,'type'=>$type,'created_at'=>now(),'updated_at'=>now()]);}
   DB::table('silisda_wilayah_imports')->insert(['source'=>'Referensi awal: transkripsi Kepmendagri 300.2.2-2138/2025 oleh cahyadsn/wilayah, edit 2026-02-13; belum pengesahan Pemkab','sha256'=>hash_file('sha256',$file),'created_at'=>now()]);
   DB::table('silisda_audit')->insert(['action'=>'seed_reference','resource'=>'wilayah','created_at'=>now()]);
  });
 }
}

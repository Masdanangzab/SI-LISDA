<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Support\WilayahTanbu;
class ImportWilayah extends Command {
 protected $signature='silisda:import-wilayah {file : CSV UTF-8 dari sumber resmi} {--apply : Simpan setelah pemeriksaan} {--source= : Nomor dokumen/sumber resmi yang sudah diperiksa}';
 protected $description='Impor master wilayah; default hanya validasi';
 public function handle():int {
  $f=@fopen($this->argument('file'),'r');if(!$f){$this->error('File tidak dapat dibuka.');return 1;}
  $expected=['kode_kecamatan','nama_kecamatan','kode_desa','nama_desa','jenis'];$header=fgetcsv($f,0,',','"','');if($header)$header[0]=preg_replace('/^\xEF\xBB\xBF/','',$header[0]);if($header!==$expected){fclose($f);$this->error('Header CSV tidak sesuai.');return 1;}
  $districts=[];$villages=[];$rows=[];$line=1;while(($row=fgetcsv($f,0,',','"',''))!==false){$line++;if($row===[null])continue;if(count($row)!==5){fclose($f);$this->error('Kolom salah pada baris '.$line);return 1;}[$dc,$dn,$vc,$vn,$type]=array_map('trim',$row);if(!$dc||!$dn||!$vc||!$vn||strlen($dc)>30||strlen($vc)>30||mb_strlen($dn)>150||mb_strlen($vn)>150||!in_array($type,['desa','kelurahan'],true)||isset($villages[$vc])||(isset($districts[$dc])&&$districts[$dc]!==$dn)){fclose($f);$this->error('Data konflik atau tidak valid pada baris '.$line);return 1;}$rows[]=[$dc,$dn,$vc,$vn,$type];$districts[$dc]=$dn;$villages[$vc]=[$dc,$vn,$type];if(count($villages)>10000){fclose($f);$this->error('Batas impor 10.000 desa.');return 1;}}fclose($f);
  $reference=json_decode(file_get_contents(base_path('templates/referensi_wilayah_157.json')),true,512,JSON_THROW_ON_ERROR);
  $errors=WilayahTanbu::check($rows,$reference);if($errors){foreach($errors as $error)$this->error($error);return 1;}
  $this->info('12 kecamatan, 157 desa/kelurahan. Bentuk, induk, jenis, dan cakupan nama cocok. Keaslian kode individual wajib diverifikasi dengan dokumen resmi.');if(!$this->option('apply'))return 0;
  $source=trim((string)$this->option('source'));if(!$source||strlen($source)>500){$this->error('Cantumkan --source dengan nomor/versi dokumen resmi yang sudah diverifikasi.');return 1;}
  if(DB::table('districts')->whereNotIn('code',array_keys($districts))->exists()||DB::table('villages')->whereNotIn('code',array_keys($villages))->exists()){$this->error('Ada wilayah lama di luar snapshot. Rekonsiliasi manual; tidak dihapus otomatis.');return 1;}
  $checksum=hash_file('sha256',$this->argument('file'));DB::transaction(function()use($districts,$villages,$source,$checksum){foreach($districts as $code=>$name){$old=DB::table('districts')->where('code',(string)$code)->first();if($old&&$old->name!==$name)throw new \RuntimeException('Konflik kode kecamatan; tidak ditimpa.');if(!$old)DB::table('districts')->insert(['code'=>(string)$code,'name'=>$name,'created_at'=>now(),'updated_at'=>now()]);}foreach($villages as $code=>[$dc,$name,$type]){$id=DB::table('districts')->where('code',$dc)->value('id');$old=DB::table('villages')->where('code',(string)$code)->first();if($old&&($old->name!==$name||$old->type!==$type||(int)$old->district_id!==(int)$id))throw new \RuntimeException('Konflik kode desa; tidak ditimpa.');if(!$old)DB::table('villages')->insert(['code'=>(string)$code,'name'=>$name,'type'=>$type,'district_id'=>$id,'created_at'=>now(),'updated_at'=>now()]);}DB::table('silisda_audit')->insert(['user_id'=>null,'action'=>'cli_import','resource'=>'wilayah','created_at'=>now()]);DB::table('silisda_wilayah_imports')->insert(['source'=>$source,'sha256'=>$checksum,'created_at'=>now()]);});$this->info('Master wilayah tersimpan.');return 0;
 }
}

<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
class ImportBatasWilayah extends Command {
 protected $signature='silisda:import-batas {file : GeoJSON Polygon/MultiPolygon WGS84, properties.code} {--source= : Dokumen/sumber resmi yang telah disahkan} {--apply : Aktifkan setelah validasi}';
 protected $description='Validasi cakupan batas desa/kelurahan; tidak mengunduh citra Google';
 private function ring($ring):bool{if(!is_array($ring)||count($ring)<4||$ring[0]!==$ring[count($ring)-1])return false;foreach($ring as $c){if(!is_array($c)||count($c)<2||!is_numeric($c[0])||!is_numeric($c[1])||!is_finite((float)$c[0])||!is_finite((float)$c[1])||abs((float)$c[0])>180||abs((float)$c[1])>90)return false;}return true;}
 public function handle():int{
  $file=$this->argument('file');if(!is_file($file)||filesize($file)>50000000){$this->error('File tidak ada atau lebih dari 50 MB.');return 1;}
  $codes=DB::table('villages')->pluck('code')->all();if(count($codes)!==157||DB::table('districts')->count()!==12||!DB::table('silisda_wilayah_imports')->exists()){$this->error('Impor master resmi dahulu.');return 1;}
  $raw=file_get_contents($file);try{$geo=json_decode($raw,true,512,JSON_THROW_ON_ERROR);}catch(\Throwable $e){$this->error('JSON tidak valid.');return 1;}
  if(($geo['type']??null)!=='FeatureCollection'||!is_array($geo['features']??null)||count($geo['features'])!==157){$this->error('Perlu FeatureCollection 157 fitur (satu per kode desa/kelurahan).');return 1;}
  $seen=[];$clean=[];foreach($geo['features'] as $f){$code=$f['properties']['code']??'';$g=$f['geometry']??[];$type=$g['type']??'';if(!is_string($code)||!in_array($code,$codes,true)||isset($seen[$code])||!in_array($type,['Polygon','MultiPolygon'],true)){$this->error('Kode berulang/tidak dikenal atau geometri salah.');return 1;}$seen[$code]=true;$polys=$type==='Polygon'?[$g['coordinates']??null]:($g['coordinates']??null);if(!is_array($polys)||!count($polys))return 1;foreach($polys as $poly){if(!is_array($poly)||!count($poly))return 1;foreach($poly as $ring)if(!$this->ring($ring)){$this->error('Ring tidak valid: '.$code);return 1;}}$clean[]=['type'=>'Feature','properties'=>['code'=>$code],'geometry'=>['type'=>$type,'coordinates'=>$g['coordinates']]];}
  $this->info('157 kode cocok dan bentuk geometri lolos pemeriksaan dasar. Akurasi, topologi, CRS, dan legalitas perlu pengesahan GIS.');if(!$this->option('apply'))return 0;$source=trim((string)$this->option('source'));if(!$source||strlen($source)>500){$this->error('Sumber resmi wajib diisi.');return 1;}
  $out=storage_path('app/private');if(!is_dir($out)&&!mkdir($out,0700,true))return 1;$tmp=tempnam($out,'batas_');if(!$tmp)return 1;$json=json_encode(['type'=>'FeatureCollection','features'=>$clean,'source'=>$source,'sha256'=>hash('sha256',$raw),'imported_at'=>now()->toIso8601String()],JSON_THROW_ON_ERROR);if(file_put_contents($tmp,$json)===false||!rename($tmp,$out.'/wilayah-tanbu.geojson')){@unlink($tmp);$this->error('Gagal menyimpan.');return 1;}$this->info('Batas diaktifkan.');return 0;
 }
}

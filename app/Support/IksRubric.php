<?php
namespace App\Support;
final class IksRubric {
 public const VERSION='2026-pilot-1';
 public const METRICS=[
 'activity'=>[25,'Keaktifan kegiatan','Kegiatan terlaksana dengan bukti / target kegiatan bulanan yang disepakati'],
 'participation'=>[20,'Partisipasi anggota','Anggota unik yang berpartisipasi / anggota aktif dalam periode'],
 'posts'=>[15,'Keaktifan Poskamling','Poskamling aktif terverifikasi / Poskamling terinventarisasi'],
 'administration'=>[15,'Ketertiban administrasi','Berkas administrasi lengkap / berkas wajib sesuai daftar periksa'],
 'training'=>[10,'Peningkatan kapasitas','Realisasi kegiatan peningkatan kapasitas / target kegiatan periode'],
 'followup'=>[10,'Tindak lanjut laporan','Aduan jatuh tempo yang selesai sesuai standar / seluruh aduan jatuh tempo'],
 'freshness'=>[5,'Pemutakhiran data','Profil anggota yang diperiksa pada periode / profil wajib diperiksa']];
 public static function score(array $rows,?array $weights=null):?float {$weights??=self::defaults();if(count($rows)!==count(self::METRICS))return null;$sum=0;foreach(self::METRICS as $key=>$m){$r=$rows[$key]??null;if(!is_array($r)||!isset($r['numerator'],$r['denominator']))return null;$n=$r['numerator'];$d=$r['denominator'];if(!is_int($n)||!is_int($d)||$n<0||$d<=0)return null;if(!in_array($key,['activity','training'],true)&&$n>$d)return null;$sum+=$weights[$key]*min(1,$n/$d);}return round($sum,2);}
 public static function defaults():array{return array_map(fn($m)=>$m[0],self::METRICS);}
 /** Rubrik yang berlaku: konfigurasi yang disetujui terakhir, atau rubrik pilot bawaan. */
 public static function active():array{$c=\Illuminate\Support\Facades\DB::table('silisda_index_configs')->where('status','disetujui')->orderByDesc('approved_at')->orderByDesc('id')->first();return $c?['version'=>$c->version,'weights'=>json_decode($c->weights,true)]:['version'=>self::VERSION,'weights'=>self::defaults()];}
 /** Penilaian lama tetap memakai bobot versinya sendiri. */
 public static function weightsFor(string $version):array{static $c=[];if($version===self::VERSION)return self::defaults();return $c[$version]??=json_decode(\Illuminate\Support\Facades\DB::table('silisda_index_configs')->where('version',$version)->value('weights')??'null',true)??self::defaults();}
}

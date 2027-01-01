<?php
namespace App\Support;
final class WilayahTanbu {
 public static function normal(string $s):string{return strtolower(preg_replace('/[^a-zA-Z0-9]/','',trim($s)));}
 public static function check(array $rows,array $reference):array {
  $errors=[];$seen=[];$names=[];
  foreach($rows as $i=>$row){[$dc,$dn,$vc,$vn,$type]=$row;$ref=$reference[$dc]??null;
   if(!$ref||self::normal($dn)!==self::normal($ref['name'])){$errors[]='Kecamatan tidak sesuai referensi pada baris '.($i+2);continue;}
   if(!preg_match('/^'.preg_quote($dc,'/').'\.[12][0-9]{3}$/D',$vc)||($type==='kelurahan'&&!str_starts_with(substr($vc,-4),'1'))||($type==='desa'&&!str_starts_with(substr($vc,-4),'2')))$errors[]='Kode desa/kelurahan atau induk/jenis tidak valid pada baris '.($i+2);
   if(isset($seen[$vc]))$errors[]='Kode berulang: '.$vc;$seen[$vc]=true;
   $key=$dc.'|'.self::normal($vn).'|'.$type;if(isset($names[$key]))$errors[]='Nama dan jenis berulang pada baris '.($i+2);$names[$key]=true;
  }
  $expected=[];foreach($reference as $dc=>$d)foreach($d['villages'] as $v)$expected[$dc.'|'.self::normal($v['name']).'|'.$v['type']]=true;
  foreach(array_diff_key($expected,$names) as $key=>$v)$errors[]='Wilayah referensi belum tercakup: '.$key;
  foreach(array_diff_key($names,$expected) as $key=>$v)$errors[]='Nama/jenis berbeda dari referensi Pemkab: '.$key;
  if(count($rows)!==157||count($seen)!==157||count($reference)!==12)$errors[]='Cakupan harus 12 kecamatan dan 157 desa/kelurahan untuk snapshot ini.';
  return $errors;
 }
}

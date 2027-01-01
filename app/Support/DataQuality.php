<?php
namespace App\Support;
final class DataQuality {
 /** Rincian laporan dengan koordinat dan status dari kolom utama; data lama hanya menyimpannya di dalam rincian. */
 public static function details(object $r): array {
  $d=json_decode($r->details,true)?:[];
  if(isset($r->lat,$r->lon)){$d['lat']=(float)$r->lat;$d['lon']=(float)$r->lon;}
  if(isset($r->verify_status))$d['verifikasi']=$r->verify_status;
  return $d;
 }
 public static function memberFlags(object $member): array {
  $flags=[];
  foreach(['sk_number'=>'missing_sk','appointed_on'=>'missing_appointment','position'=>'missing_position'] as $field=>$flag){if(trim((string)($member->$field??''))==='')$flags[]=$flag;}
  return $flags;
 }
 public static function recordFlags(string $module,array $details): array {
  if($module==='aduan'&&($details['verifikasi']??null)==='menunggu')return ['pending_complaint'];
  if($module==='poskamling'){
   $flags=[];if(in_array($details['kondisi']??null,['rusak_ringan','rusak_berat'],true))$flags[]='damaged_post';
   if(!isset($details['lat'],$details['lon'])||!is_numeric($details['lat'])||!is_numeric($details['lon'])||abs((float)$details['lat'])>90||abs((float)$details['lon'])>180)$flags[]='missing_coordinates';
   return $flags;
  }
  return [];
 }
}

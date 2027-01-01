<?php
namespace App\Support;
final class Scope {
 public const ROLES=['admin','kabupaten','verifikator','kecamatan','desa'];
 public static function valid(string $role,?int $district,?int $village):bool {return match($role){'admin','kabupaten','verifikator'=>$district===null&&$village===null,'kecamatan'=>$district!==null&&$village===null,'desa'=>$district===null&&$village!==null,default=>false};}
 public static function county(string $role):bool{return in_array($role,['admin','kabupaten','verifikator'],true);}
 public static function allows(string $role,?int $district,?int $village,int $targetDistrict,int $targetVillage):bool {if(!self::valid($role,$district,$village))return false;return self::county($role)||($role==='kecamatan'&&$district===$targetDistrict)||($role==='desa'&&$village===$targetVillage);}
 public static function write(string $role):bool{return in_array($role,['admin','kabupaten','kecamatan','desa'],true);}
}

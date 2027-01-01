<?php
require __DIR__.'/../app/Support/WilayahTanbu.php';
use App\Support\WilayahTanbu;
$ref=json_decode(file_get_contents(__DIR__.'/../templates/referensi_wilayah_157.json'),true,512,JSON_THROW_ON_ERROR);
// Synthetic code suffixes used in memory only; never seed them into real database.
$rows=[];foreach($ref as $dc=>$r){$n=0;foreach($r['villages'] as $v){$n++;$rows[]=[$dc,$r['name'],$dc.'.'.($v['type']==='desa'?'2':'1').str_pad((string)$n,3,'0',STR_PAD_LEFT),$v['name'],$v['type']];}}
$tests=['12 kecamatan'=>count($ref)===12,'157 wilayah'=>count($rows)===157,'5 kelurahan'=>count(array_filter($rows,fn($v)=>$v[4]==='kelurahan'))===5,'152 desa'=>count(array_filter($rows,fn($v)=>$v[4]==='desa'))===152,'validasi struktur lengkap sintetis'=>WilayahTanbu::check($rows,$ref)===[]];
$a=$rows;array_pop($a);$tests['tolak cakupan kurang']=WilayahTanbu::check($a,$ref)!==[];
$a=$rows;$a[1][2]=$a[0][2];$tests['tolak kode ganda']=WilayahTanbu::check($a,$ref)!==[];
$a=$rows;$a[0][2]='63.01.01.1001';$tests['tolak kabupaten lain']=WilayahTanbu::check($a,$ref)!==[];
$a=$rows;$a[0][2]='63.10.02.1001';$tests['tolak induk salah']=WilayahTanbu::check($a,$ref)!==[];
$a=$rows;$a[0][2]='63.10.01.2001';$tests['tolak kode jenis salah']=WilayahTanbu::check($a,$ref)!==[];
$a=$rows;$a[0][3]='Wilayah Uji Fiktif';$tests['tolak nama tidak cocok']=WilayahTanbu::check($a,$ref)!==[];
$a=$rows;$a[0][2]='';$tests['tolak kode kosong']=WilayahTanbu::check($a,$ref)!==[];
$f=fopen(__DIR__.'/../templates/wilayah_157_kemendagri_2025.csv','r');fgetcsv($f,0,',','"','');$real=[];while(($r=fgetcsv($f,0,',','"',''))!==false)$real[]=$r;fclose($f);$tests['snapshot 157 kode terisi']=WilayahTanbu::check($real,$ref)===[];$codes=array_column($real,2);$tests['contoh kode Batulicin']=in_array('63.10.01.1007',$codes,true);$tests['contoh kode Kusan Hilir']=in_array('63.10.02.2034',$codes,true);$tests['contoh kode Teluk Kepayang']=in_array('63.10.12.2010',$codes,true);foreach($tests as $name=>$ok){if(!$ok){echo 'FAIL '.$name.PHP_EOL;exit(1);}echo 'PASS '.$name.PHP_EOL;}echo count($tests).'/'.count($tests).' PASS'.PHP_EOL;

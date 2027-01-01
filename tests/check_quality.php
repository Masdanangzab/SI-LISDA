<?php
require __DIR__.'/../app/Support/DataQuality.php';
use App\Support\DataQuality as Q;
$cases=[
 'missing fields'=>Q::memberFlags((object)[])===['missing_sk','missing_appointment','missing_position'],
 'complete fields'=>Q::memberFlags((object)['sk_number'=>'SK-UJI','appointed_on'=>'2026-01-01','position'=>'Anggota'])===[],
 'blank fields'=>Q::memberFlags((object)['sk_number'=>'  ','appointed_on'=>'2026-01-01','position'=>'Anggota'])===['missing_sk'],
 'pending complaint'=>Q::recordFlags('aduan',['verifikasi'=>'menunggu'])===['pending_complaint'],
 'verified complaint'=>Q::recordFlags('aduan',['verifikasi'=>'terverifikasi'])===[],
 'damaged post'=>Q::recordFlags('poskamling',['kondisi'=>'rusak_berat','lat'=>-3,'lon'=>116])===['damaged_post'],
 'invalid coords'=>Q::recordFlags('poskamling',['kondisi'=>'baik','lat'=>91,'lon'=>116])===['missing_coordinates'],
 'missing coords'=>Q::recordFlags('poskamling',['kondisi'=>'baik'])===['missing_coordinates'],
 'valid post'=>Q::recordFlags('poskamling',['kondisi'=>'baik','lat'=>-3,'lon'=>116])===[],
 'other module'=>Q::recordFlags('kegiatan',[])===[]];
foreach($cases as $label=>$ok){echo ($ok?'PASS ':'FAIL ').$label.PHP_EOL;if(!$ok)exit(1);}echo count($cases).'/'.count($cases).' PASS'.PHP_EOL;

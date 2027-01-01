<?php
require __DIR__.'/../app/Support/Reporting.php';
use App\Support\Reporting;
$r=(object)['name'=>'=1+1','district_name'=>'Kecamatan Uji','village_name'=>'Desa Uji','position'=>null,'active'=>1,'nik'=>'1234567890123456','phone'=>'rahasia','address'=>'rahasia'];
$checks=[Reporting::memberRow($r)===['=1+1','Kecamatan Uji','Desa Uji','','Aktif'],count(Reporting::memberRow($r))===5,!str_contains(json_encode(Reporting::memberRow($r)),$r->nik),!str_contains(json_encode(Reporting::memberRow($r)),'rahasia')];$r->active=0;$checks[]=Reporting::memberRow($r)[4]==='Nonaktif';foreach($checks as $i=>$ok){echo ($ok?'PASS':'FAIL').' reporting '.($i+1).PHP_EOL;if(!$ok)exit(1);}

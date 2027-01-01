<?php
require __DIR__.'/../app/Support/EvidenceIntegrity.php';
require __DIR__.'/../app/Support/IpmEvidenceAudit.php';
use App\Support\IpmEvidenceAudit as A;
function runCase($data,$n,$linked,$source,$hash=null) { $s=fopen('php://temp','w+b'); fwrite($s,$data); rewind($s); try{return A::classify($s,$n,$linked,$source,$hash);}finally{fclose($s);} }
$d=str_repeat('synthetic',10000); $n=strlen($d); $source=(object)['bytes'=>$n,'sha256'=>hash('sha256',$d)];
$cases=[
'new direct valid'=>runCase($d,$n,false,null,$source->sha256)==='ipm_hash_ok',
'new direct altered'=>runCase('X'.substr($d,1),$n,false,null,$source->sha256)==='ipm_failed',
'new direct malformed hash'=>runCase($d,$n,false,null,'bad')==='ipm_failed',
'linked conflicting hash'=>runCase($d,$n,true,$source,str_repeat('a',64))==='ipm_failed',
'linked matching hash'=>runCase($d,$n,true,$source,$source->sha256)==='ipm_link_ok',
'linked valid'=>runCase($d,$n,true,$source)==='ipm_link_ok',
'linked modified'=>runCase('X'.substr($d,1),$n,true,$source)==='ipm_failed',
'linked missing source'=>runCase($d,$n,true,null)==='ipm_failed',
'legacy size only'=>runCase($d,$n,false,null)==='ipm_legacy_unverified',
'legacy truncated'=>runCase(substr($d,1),$n,false,null)==='ipm_failed',
'legacy appended'=>runCase($d.'x',$n,false,null)==='ipm_failed',
'missing stream'=>A::classify(null,$n,false,null)==='ipm_failed',
'oversize'=>runCase($d,10485761,false,null)==='ipm_failed'];
foreach($cases as $k=>$v){echo ($v?'PASS ':'FAIL ').$k.PHP_EOL;if(!$v)exit(1);}echo count($cases).'/'.count($cases).' PASS'.PHP_EOL;

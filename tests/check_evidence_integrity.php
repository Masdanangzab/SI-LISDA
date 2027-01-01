<?php
require __DIR__.'/../app/Support/EvidenceIntegrity.php';
use App\Support\EvidenceIntegrity as I;
function check(string $data,string $hash,int $size):bool { $s=fopen('php://temp','w+b');fwrite($s,$data);rewind($s);try{return I::matches($s,$hash,$size);}finally{fclose($s);} }
$d=str_repeat('synthetic',20000);$h=hash('sha256',$d);$n=strlen($d);
$cases=['valid multi-chunk'=>check($d,$h,$n),'changed same size'=>!check('X'.substr($d,1),$h,$n),'truncated'=>!check(substr($d,1),$h,$n),'appended'=>!check($d.'x',$h,$n),'bad hash'=>!check($d,'invalid',$n),'empty'=>!check('',hash('sha256',''),0),'oversize metadata'=>!check($d,$h,10485761),'missing stream'=>!I::matches(null,$h,$n)];
foreach($cases as $k=>$v){echo ($v?'PASS ':'FAIL ').$k.PHP_EOL;if(!$v)exit(1);}echo count($cases).'/'.count($cases).' PASS'.PHP_EOL;

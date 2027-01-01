<?php
require __DIR__.'/../app/Support/WhatsAppIngress.php';
use App\Support\WhatsAppIngress as W;
$body='{"synthetic":true}'; $secret='synthetic-test-secret'; $sig='sha256='.hash_hmac('sha256',$body,$secret);
$loc=fn($a,$b)=>['type'=>'location','location'=>['latitude'=>$a,'longitude'=>$b]];
$tests=[W::authentic($body,$sig,$secret),!W::authentic($body.' ',$sig,$secret),!W::authentic($body,$sig,''),!W::authentic($body,'',$secret),W::location($loc(-3.5,115.8))===['lat'=>-3.5,'lon'=>115.8,'source'=>'whatsapp_shared_pin'],W::location($loc(0,0))!==null,W::location($loc(91,0))===null,W::location($loc(0,-181))===null,W::location($loc('0',0))===null,W::location($loc(NAN,0))===null,W::location(['type'=>'text'])===null,W::location(['type'=>'location','location'=>[]])===null];
foreach($tests as $i=>$ok){echo ($ok?'PASS':'FAIL').' '.($i+1).PHP_EOL;if(!$ok)exit(1);} echo count($tests).'/'.count($tests).' PASS'.PHP_EOL;

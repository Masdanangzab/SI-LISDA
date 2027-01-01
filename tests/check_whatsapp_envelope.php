<?php
require __DIR__.'/../app/Support/WhatsAppIngress.php';
require __DIR__.'/../app/Support/WhatsAppEnvelope.php';
use App\Support\WhatsAppEnvelope as W;
$m=['id'=>'wamid.synthetic','from'=>'62000000001','type'=>'location','location'=>['latitude'=>-3.0,'longitude'=>115.0]];
$v=['messaging_product'=>'whatsapp','metadata'=>['phone_number_id'=>'phone-test'],'messages'=>[$m,$m]];
$d=['object'=>'whatsapp_business_account','entry'=>[['id'=>'account-test','changes'=>[['field'=>'messages','value'=>$v]]]]];
function run($d,$sig=null,$account='account-test',$phone='phone-test'){ $b=json_encode($d,JSON_THROW_ON_ERROR);return W::parse($b,$sig??'sha256='.hash_hmac('sha256',$b,'synthetic-secret'),'synthetic-secret',$account,$phone); }
$n=0;function check($ok){global $n;if(!$ok)throw new RuntimeException('FAIL '.($n+1));echo 'PASS '.(++$n).PHP_EOL;}
check(count(run($d))===1);check(run($d)[0]['location']['lat']===-3.0);check(run($d,null,'wrong')===[]);check(run($d,null,'account-test','wrong')===[]);
try{run($d,'sha256=bad');check(false);}catch(InvalidArgumentException){check(true);}
$x=$d;$x['entry'][0]['changes'][0]['value']['messages'][0]['location']['latitude']=91;$x['entry'][0]['changes'][0]['value']['messages'][1]['location']['latitude']=91;check(run($x)===[]);
$x=$d;unset($x['entry'][0]['changes'][0]['value']['messages']);check(run($x)===[]);
$x=$d;$x['entry'][0]['changes'][0]['value']['messages']= [['id'=>'wamid.test','type'=>'location','location'=>['latitude'=>0,'longitude'=>0]]];check(run($x)===[]);
try{run($d,null,'');check(false);}catch(InvalidArgumentException){check(true);}
echo "$n/9 PASS\n";

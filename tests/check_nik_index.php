<?php
require __DIR__.'/../app/Support/NikIndex.php';
use App\Support\NikIndex;
function check($ok,$name){if(!$ok)throw new RuntimeException($name);echo "PASS $name\n";}
$a=NikIndex::key('base64:'.base64_encode(str_repeat('a',32)));
$b=NikIndex::key('base64:'.base64_encode(str_repeat('b',32)));
$n='0000000000000001';
$h=NikIndex::digest($n,$a);
check(strlen($h)===64,'digest length');
check($h===NikIndex::digest($n,$a),'deterministic');
check($h!==NikIndex::digest($n,$b),'different key');
check($h!==NikIndex::digest('0000000000000002',$a),'different NIK');
check($h!==NikIndex::fingerprint($a),'domain separation');
check(NikIndex::fingerprint($a)!==NikIndex::fingerprint($b),'key mismatch');
foreach ([null,'','base64:!!!','base64:'.base64_encode('short')] as $bad){try{NikIndex::key($bad);$ok=false;}catch(RuntimeException){$ok=true;}check($ok,'invalid key rejected');}
try{NikIndex::digest('123',$a);$ok=false;}catch(InvalidArgumentException){$ok=true;}check($ok,'invalid NIK rejected');

<?php
require __DIR__.'/../app/Support/ExportCleanup.php';
use App\Support\ExportCleanup as C;
$d=sys_get_temp_dir().'/silisda-clean-'.bin2hex(random_bytes(8));mkdir($d,0700);$now=time();$n=0;
function check($ok,$label){global $n;if(!$ok)throw new RuntimeException($label);$n++;echo "PASS $label\n";}
try {
$a=$d.'/silisda-xlsx-'.str_repeat('a',32);$b=$d.'/silisda-xlsx-'.str_repeat('b',32);$c=$d.'/silisda-xlsx-'.str_repeat('c',32);$e=$d.'/silisda-xlsx-'.str_repeat('e',32);$f=$d.'/silisda-xlsx-'.str_repeat('f',32);
file_put_contents($a,'old');touch($a,$now-86400);file_put_contents($b,'new');file_put_contents($d.'/other','keep');touch($d.'/other',$now-90000);symlink($a,$c);mkdir($e);link($d.'/other',$f);
check(C::run($d,$now)['eligible']===1 && file_exists($a),'dry run only');
check(C::run($d,$now,true)['deleted']===1 && !file_exists($a),'expired removed');
check(file_exists($b),'fresh preserved');check(is_link($c),'symlink preserved');check(is_dir($e),'directory preserved');check(file_exists($f)&&file_exists($d.'/other'),'hardlink and unrelated preserved');
check(C::run($d,$now,true)['deleted']===0,'idempotent');check(C::run($d.'/missing',$now)['eligible']===0,'missing directory');
chmod($d,0755);$denied=false;try{C::run($d,$now);}catch(RuntimeException){$denied=true;}check($denied,'public directory rejected');chmod($d,0700);
} finally {foreach(new FilesystemIterator($d) as $x){if($x->isDir()&&!$x->isLink())rmdir($x->getPathname());else unlink($x->getPathname());}rmdir($d);}
echo "$n checks passed\n";

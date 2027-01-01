<?php
require __DIR__.'/../app/Support/UploadGuard.php';
require __DIR__.'/../app/Support/ExportTemp.php';
use App\Support\UploadGuard as U;
use App\Support\ExportTemp as E;
$dir=sys_get_temp_dir().'/silisda-test-'.bin2hex(random_bytes(8));mkdir($dir,0700);
$n=0;function check($ok,$label){global $n;$n++;echo ($ok?'PASS':'FAIL')." $label\n";if(!$ok)throw new RuntimeException($label);}
try {
$p=$dir.'/sample';file_put_contents($p,"%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF\n");check(U::extension($p)==='pdf','PDF signature and EOF');
file_put_contents($p,"%PDF-1.4\nno end");check(U::extension($p)===null,'PDF truncated');
file_put_contents($p,'<?php echo 1;');check(U::extension($p)===null,'script rejected');
file_put_contents($p,'');check(U::extension($p)===null,'empty rejected');
file_put_contents($p,base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jR1sAAAAASUVORK5CYII='));check(U::extension($p)==='png','PNG header');
$f=fopen($p,'c');ftruncate($f,10485761);fclose($f);check(U::extension($p)===null,'oversize rejected');
check(U::extension($dir.'/missing')===null,'missing rejected');
symlink($p,$dir.'/link');check(U::extension($dir.'/link')===null,'symlink rejected');
$a=E::create($dir.'/exports');$b=E::create($dir.'/exports');check($a!==$b && is_file($a)&&is_file($b),'unique exports');check((fileperms($a)&0777)===0600 && (fileperms(dirname($a))&0777)===0700,'private permissions');
mkdir($dir.'/public',0755);chmod($dir.'/public',0755);$denied=false;try{E::create($dir.'/public');}catch(RuntimeException){$denied=true;}check($denied,'public directory rejected');
} finally {foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST) as $f){if($f->isDir()&&!$f->isLink())rmdir($f->getPathname());else unlink($f->getPathname());}rmdir($dir);}
echo "$n checks passed\n";

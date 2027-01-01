<?php
require __DIR__.'/../app/Support/Scope.php';
use App\Support\Scope;
$tests=[Scope::allows('admin',null,null,1,2),Scope::allows('kabupaten',null,null,1,2),Scope::allows('verifikator',null,null,1,2),Scope::allows('kecamatan',1,null,1,2),!Scope::allows('kecamatan',1,null,2,2),Scope::allows('desa',null,2,1,2),!Scope::allows('desa',null,2,1,3),!Scope::allows('unassigned',null,null,1,2),!Scope::allows('desa',null,null,1,2),!Scope::allows('admin',1,null,1,2),!Scope::write('verifikator'),Scope::write('desa')];foreach($tests as $i=>$t){if(!$t){fwrite(STDERR,'FAIL '.($i+1).PHP_EOL);exit(1);}echo 'PASS scope '.($i+1).PHP_EOL;}echo count($tests).'/'.count($tests).' PASS'.PHP_EOL;

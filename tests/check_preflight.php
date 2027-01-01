<?php
require __DIR__.'/../ops/preflight.php';
$all=['ctype','curl','dom','fileinfo','filter','hash','mbstring','openssl','pcre','PDO','pdo_mysql','pdo_sqlite','session','tokenizer','xml','xmlwriter','zip','gd','simplexml','xmlreader','zlib'];
$cases=[ 'compatible'=>ready(preflight($all,80400,true)), 'old PHP'=>!ready(preflight($all,80200,true)), 'unvalidated PHP'=>!ready(preflight($all,80600,true)), 'missing driver'=>!ready(preflight(array_diff($all,['pdo_mysql']),80400,true)), 'missing composer'=>!ready(preflight($all,80400,false)), 'sqlite tests unavailable'=>!ready(preflight(array_diff($all,['pdo_sqlite']),80400,true)) ];
foreach($cases as $name=>$ok){echo ($ok?'PASS ':'FAIL ').$name.PHP_EOL;if(!$ok)exit(1);}

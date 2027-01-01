<?php
require __DIR__.'/../ops/check-framework-lock.php';
foreach (['v13.44.9'=>false,'v13.45.0'=>false,'v13.46.0'=>true,'13.46.1'=>true,'13.45.0-RC1'=>false,'14.0.0'=>false,'dev-main'=>false,'12.99.0'=>false] as $version=>$expected) {
    if (frameworkLockSafe(['packages'=>[['name'=>'laravel/framework','version'=>$version]]]) !== $expected) exit(1);
}
if (frameworkLockSafe([]) || frameworkLockSafe(['packages'=>array_fill(0,2,['name'=>'laravel/framework','version'=>'13.45.0'])])) exit(1);
echo "10 synthetic cases PASS\n";

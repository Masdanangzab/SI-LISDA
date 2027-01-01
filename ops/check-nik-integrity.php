<?php
// CLI only; run on isolated staging or approved offline maintenance.
if (PHP_SAPI !== 'cli') exit(1);
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
try {
    if (!$app->environment('testing') && !$app->isDownForMaintenance()) throw new RuntimeException();
    $key = App\Support\NikIndex::configuredKey();
    $count = $bad = 0;
    Illuminate\Support\Facades\DB::table('members')->select('id','nik','nik_hash')->chunkById(200,function($rows) use ($key,&$count,&$bad) {
        foreach ($rows as $row) {
            ++$count;
            try {
                $expected = App\Support\NikIndex::digest(Illuminate\Support\Facades\Crypt::decryptString($row->nik),$key);
                if (!hash_equals($expected,$row->nik_hash)) ++$bad;
            } catch (Throwable) { ++$bad; }
        }
    });
    echo "Jumlah diperiksa: $count; tidak konsisten: $bad\n";
    exit($bad === 0 ? 0 : 1);
} catch (Throwable) { fwrite(STDERR,"Pemeriksaan gagal; periksa konfigurasi secara privat.\n"); exit(1); }

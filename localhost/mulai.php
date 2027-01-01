<?php

use App\Models\User;
use App\Support\Scope;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

/**
 * Menyiapkan dan membuka SI-LISDA di komputer sendiri (http://127.0.0.1).
 * Memakai SQLite, jadi MySQL tidak diperlukan. Hanya untuk mencoba; bukan untuk server.
 *
 *   php localhost/mulai.php            bertanya isi awal, menyiapkan bila perlu, lalu membuka peramban
 *   --contoh | --kosong                isi awal tanpa pertanyaan
 *   --ulang                            menyisihkan data sekarang, lalu menyiapkan dari awal
 *   --siapkan-saja | --tanpa-peramban  untuk pengujian
 */
$root = dirname(__DIR__);
chdir($root);
$flags = array_slice($argv, 1);
$has = fn (string $f): bool => in_array('--'.$f, $flags, true);
$say = function (string $text): void {
    echo $text.PHP_EOL;
};
$stop = function (string $text) use ($say): never {
    $say(PHP_EOL.'GAGAL: '.$text);
    exit(1);
};

if (PHP_VERSION_ID < 80300 || PHP_VERSION_ID >= 80600) {
    $stop('Diperlukan PHP 8.3 sampai 8.5, yang terpasang '.PHP_VERSION.'.');
}
$missing = array_filter(['ctype', 'curl', 'dom', 'fileinfo', 'gd', 'mbstring', 'openssl', 'pdo_sqlite', 'simplexml', 'xmlreader', 'xmlwriter', 'zip'], fn ($e) => ! extension_loaded($e));
if ($missing) {
    $stop('Ekstensi PHP belum aktif: '.implode(', ', $missing).'.');
}
if (! is_file('vendor/autoload.php')) {
    $stop('Folder vendor tidak ada. Gunakan ZIP paket localhost, bukan unduhan kode sumber, atau jalankan composer install.');
}

$env = $root.'/.env';
$db = $root.'/database/database.sqlite';
$notes = $root.'/AKUN-LOCALHOST.txt';

// Folder ini mungkin sudah dipakai untuk server sungguhan; jangan menyentuhnya.
if (is_file($env) && ! str_contains((string) file_get_contents($env), 'SILISDA_LOCALHOST=true')) {
    $stop('File .env di folder ini bukan buatan peluncur localhost, jadi tidak diubah. Ekstrak paket ke folder baru.');
}

/** Mencari server SI-LISDA yang sudah berjalan dari folder ini, atau porta kosong. */
$open = function (int $port): bool {
    $s = @fsockopen('127.0.0.1', $port, $no, $err, 0.5);
    if ($s) {
        fclose($s);
    }

    return (bool) $s;
};
$running = $root.'/storage/app/localhost-port';
$port = is_file($running) ? (int) file_get_contents($running) : 0;
// Porta yang sama bisa saja dipakai program lain setelah jendela lama ditutup.
$alive = $port > 0 && $open($port) && str_contains((string) @file_get_contents('http://127.0.0.1:'.$port.'/login', false, stream_context_create(['http' => ['timeout' => 15]])), 'SI-LISDA');
$browse = function (int $port) use ($has, $say): void {
    $url = 'http://127.0.0.1:'.$port;
    $say(PHP_EOL.'SI-LISDA terbuka di '.$url);
    if (! $has('tanpa-peramban') && PHP_OS_FAMILY === 'Windows') {
        pclose(popen('start "" "'.$url.'"', 'r'));
    }
};
if ($alive) {
    if ($has('ulang')) {
        $stop('SI-LISDA masih berjalan. Tutup jendela hitamnya dahulu, lalu ulangi.');
    }
    $say('SI-LISDA sudah berjalan.');
    $browse($port);
    exit(0);
}

if ($has('ulang') && is_file($db)) {
    $aside = $root.'/database/cadangan-'.date('Ymd-His').'.sqlite';
    if (! rename($db, $aside)) {
        $stop('Data lama tidak dapat disisihkan.');
    }
    $say('Data lama disisihkan ke '.$aside);
}

// Basis data diisi sebagai file sementara agar penyiapan yang terputus tidak meninggalkan data setengah jadi.
$fresh = ! is_file($db);
$work = $fresh ? $db.'.baru' : $db;
$mode = null;
if ($fresh) {
    $mode = $has('kosong') ? 'kosong' : ($has('contoh') ? 'contoh' : null);
    while ($mode === null) {
        $say(PHP_EOL.'Isi awal aplikasi:');
        $say('  1 = data contoh buatan, untuk melihat tampilan (disarankan)');
        $say('  2 = kosong, hanya wilayah dan satu akun administrator');
        echo 'Ketik 1 atau 2, lalu Enter: ';
        $answer = fgets(STDIN);
        $mode = $answer === false ? 'contoh' : ['' => 'contoh', '1' => 'contoh', '2' => 'kosong'][trim($answer)] ?? null;
    }
    file_put_contents($work, '');
}
if (! is_file($env)) {
    $key = fn () => 'base64:'.base64_encode(random_bytes(32));
    $set = ['APP_NAME' => '"SI-LISDA (localhost)"', 'APP_ENV' => 'local', 'APP_KEY' => $key(), 'APP_DEBUG' => 'false', 'APP_URL' => 'http://127.0.0.1:8000', 'LOG_STACK' => 'single', 'DB_CONNECTION' => 'sqlite',
        'SESSION_DRIVER' => 'file', 'CACHE_STORE' => 'file', 'QUEUE_CONNECTION' => 'sync', 'SILISDA_NIK_INDEX_KEY' => $key(), 'SILISDA_PUBLIC_INTAKE' => 'true'];
    $text = (string) file_get_contents($root.'/.env.example');
    foreach ($set as $k => $v) {
        $text = preg_replace_callback('/^'.$k.'=.*$/m', fn () => $k.'='.$v, $text, 1);
    }
    // Baris server basis data dibuang supaya SQLite memakai database/database.sqlite di folder ini.
    $text = preg_replace('/^DB_(HOST|PORT|DATABASE|USERNAME|PASSWORD)=.*\R/m', '', $text);
    file_put_contents($env, "# Dibuat oleh peluncur localhost. Jangan dipakai di server.\nSILISDA_LOCALHOST=true\n".$text);
}
foreach (['framework/cache/data', 'framework/sessions', 'framework/views', 'logs', 'app/private'] as $dir) {
    is_dir($root.'/storage/'.$dir) || mkdir($root.'/storage/'.$dir, 0775, true);
}

$password = rtrim(strtr(base64_encode(random_bytes(12)), '+/', 'xy'), '=');
foreach (['DB_DATABASE' => $work, 'SILISDA_DEMO_PASSWORD' => $password] as $k => $v) {
    $_ENV[$k] = $_SERVER[$k] = $v;
    putenv($k.'='.$v);
}
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$run = function (string $command, array $args = []) use ($kernel): void {
    if ($kernel->call($command, $args) !== 0) {
        throw new RuntimeException($kernel->output());
    }
};
try {
    $say($fresh ? PHP_EOL.'Menyiapkan data, mohon tunggu sekitar satu menit...' : 'Memeriksa pembaruan basis data...');
    $run('migrate', ['--force' => true]);
    if ($fresh) {
        if ($mode === 'contoh') {
            $run('db:seed', ['--class' => 'Database\\Seeders\\DemoSeeder', '--force' => true]);
            $rows = DB::table('users')->orderBy('id')->get(['email', 'role'])->map(fn ($u) => sprintf('  %-32s %s', $u->email, Scope::LABELS[$u->role] ?? $u->role))->all();
        } else {
            $run('db:seed', ['--force' => true]);
            User::create(['name' => 'Administrator', 'email' => 'admin@silisda.test', 'password' => $password, 'role' => 'admin', 'active' => true]);
            $rows = ['  admin@silisda.test               Administrator'];
        }
        file_put_contents($notes, implode("\r\n", ['AKUN SI-LISDA DI KOMPUTER INI', '', 'Kata sandi: '.$password, '', 'Surel untuk masuk:', ...$rows, '', 'Hanya berlaku di komputer ini. Jangan dipakai di server.', '']));
        // Koneksi dilepas dahulu karena Windows tidak dapat mengganti nama file yang masih terbuka.
        DB::purge();
        gc_collect_cycles();
        if (! rename($work, $db)) {
            throw new RuntimeException('File basis data tidak dapat disimpan.');
        }
    } else {
        $run('silisda:refresh-alerts');
    }
} catch (Throwable $e) {
    $stop($e->getMessage());
}
if (is_file($notes)) {
    $say(PHP_EOL.file_get_contents($notes));
    $say('Daftar ini juga tersimpan di AKUN-LOCALHOST.txt.');
}
if ($has('siapkan-saja')) {
    exit(0);
}

for ($port = 8000; $port <= 8020 && $open($port); $port++);
if ($port > 8020) {
    $stop('Porta 8000 sampai 8020 sedang dipakai program lain.');
}
// Server hanya mendengarkan di komputer ini dan tidak dapat dibuka dari jaringan.
unset($_ENV['DB_DATABASE'], $_SERVER['DB_DATABASE']);
putenv('DB_DATABASE');
putenv('SILISDA_DEMO_PASSWORD');
$cmd = [PHP_BINARY];
if ($ini = php_ini_loaded_file()) {
    array_push($cmd, '-c', $ini);
}
array_push($cmd, '-S', '127.0.0.1:'.$port, $root.'/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php');
$log = ['file', $root.'/storage/logs/localhost.log', 'w'];
$server = proc_open($cmd, [0 => STDIN, 1 => $log, 2 => $log], $pipes, $root.'/public');
for ($i = 0; $i < 50 && ! $open($port); $i++) {
    usleep(200000);
}
if (! is_resource($server) || ! $open($port)) {
    $stop('Server tidak dapat dimulai. Lihat storage/logs/localhost.log.');
}
file_put_contents($running, (string) $port);
$browse($port);
$say('Biarkan jendela ini terbuka selama aplikasi dipakai. Tutup jendela ini untuk berhenti.');
$code = proc_close($server);
@unlink($running);
exit($code);

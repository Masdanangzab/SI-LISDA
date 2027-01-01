<?php
namespace App\Support;
final class ExportTemp {
    /** Dedicated private directory, never public/storage. */
    public static function create(string $dir): string {
        if (!is_dir($dir) && !@mkdir($dir,0700,true) && !is_dir($dir)) throw new \RuntimeException('Folder ekspor tidak tersedia.');
        // Windows tidak mengenal izin POSIX dan selalu melaporkan 0777; di sana folder mengikuti izin akun pengguna.
        if (is_link($dir) || (PHP_OS_FAMILY !== 'Windows' && (fileperms($dir)&0077)!==0)) throw new \RuntimeException('Folder ekspor harus privat (0700).');
        $path=$dir.DIRECTORY_SEPARATOR.'silisda-xlsx-'.bin2hex(random_bytes(16));
        $f=fopen($path,'x+b');
        if (!$f) throw new \RuntimeException('Gagal membuat berkas ekspor.');
        fclose($f);
        if (!chmod($path,0600)) { @unlink($path); throw new \RuntimeException('Gagal mengamankan berkas ekspor.'); }
        return $path;
    }
}

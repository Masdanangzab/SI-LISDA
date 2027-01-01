<?php
namespace App\Support;
final class ExportCleanup {
    /** Run only while all export workers are stopped; no recursive deletion. */
    public static function run(string $dir, int $now, bool $apply=false): array {
        $result=['eligible'=>0,'deleted'=>0,'failed'=>0];
        if (is_link($dir)) throw new \RuntimeException('Direktori ekspor tidak aman.');
        if (!file_exists($dir)) return $result;
        if (!is_dir($dir) || (fileperms($dir)&0077)!==0) throw new \RuntimeException('Direktori ekspor harus privat.');
        foreach(new \FilesystemIterator($dir, \FilesystemIterator::SKIP_DOTS) as $file) {
            if (!preg_match('/\Asilisda-xlsx-[a-f0-9]{32}\z/', $file->getFilename())) continue;
            $path=$file->getPathname(); clearstatcache(true,$path);
            $s=lstat($path);
            if ($s===false) { $result['failed']++; continue; }
            if (($s['mode']&0170000)!==0100000 || $s['nlink']!==1 || $s['mtime']>$now-86400) continue;
            $result['eligible']++;
            if ($apply) { if (@unlink($path)) $result['deleted']++; else $result['failed']++; }
        }
        return $result;
    }
}

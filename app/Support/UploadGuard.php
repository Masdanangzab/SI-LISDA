<?php
namespace App\Support;

/** Basic content checks, not malware scanning or full document parsing. */
final class UploadGuard {
    public const MAX_FILE = 10485760;
    public const MAX_VIDEO = 16777216;

    public static function extension(string $path): ?string {
        clearstatcache(true, $path);
        if (!is_file($path) || is_link($path) || !is_readable($path)) return null;
        $size = filesize($path);
        if ($size === false || $size < 1 || $size > self::MAX_VIDEO) return null;
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        $head = file_get_contents($path, false, null, 0, 8);
        if ($mime === 'video/mp4') return is_string($head) && substr($head,4,4) === 'ftyp' ? 'mp4' : null;
        if ($size > self::MAX_FILE) return null;
        if ($mime === 'application/pdf') {
            if (!is_string($head) || !preg_match('/^%PDF-[12]\.[0-9]$/D', $head)) return null;
            $tail = file_get_contents($path, false, null, max(0,$size-1024));
            return is_string($tail) && preg_match('/%%EOF[\x00\x09\x0a\x0c\x0d\x20]*$/D',$tail) ? 'pdf' : null;
        }
        if (!in_array($mime,['image/jpeg','image/png'],true)) return null;
        $info = @getimagesize($path);
        if (!$info || ($info['mime'] ?? '') !== $mime || $info[0]<1 || $info[1]<1 || $info[0]>12000 || $info[1]>12000 || $info[0]*$info[1]>40000000) return null;
        return $mime === 'image/jpeg' ? 'jpg' : 'png';
    }
}

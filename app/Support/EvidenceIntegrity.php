<?php
namespace App\Support;

/** Read-only verification; never exposes paths or document content to callers. */
final class EvidenceIntegrity {
    public static function matches($stream, string $expectedHash, int $expectedBytes): bool {
        if (!is_resource($stream) || $expectedBytes < 1 || $expectedBytes > 16777216 || !preg_match('/^[a-f0-9]{64}$/D', $expectedHash)) return false;
        $ctx = hash_init('sha256');
        $bytes = 0;
        while (!feof($stream)) {
            $chunk = fread($stream, 65536);
            if ($chunk === false || ($chunk === '' && !feof($stream))) return false;
            $bytes += strlen($chunk);
            if ($bytes > $expectedBytes) return false;
            hash_update($ctx, $chunk);
        }
        return $bytes === $expectedBytes && hash_equals($expectedHash, hash_final($ctx));
    }
    public static function stored(object $doc): bool {
        $stream = null;
        try {
            $stream = \Illuminate\Support\Facades\Storage::disk('local')->readStream($doc->path);
            return self::matches($stream, (string)$doc->sha256, (int)$doc->bytes);
        } catch (\Exception $e) {
            return false;
        } finally {
            if (is_resource($stream)) fclose($stream);
        }
    }
}

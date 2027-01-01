<?php
namespace App\Support;
final class IpmEvidenceAudit {
    public static function classify($stream,int $bytes,bool $linked,?object $source, ?string $hash=null): string {
        if (!is_resource($stream) || $bytes < 1 || $bytes > 10485760) return 'ipm_failed';
        if ($linked && $hash !== null && (!$source || !hash_equals((string)$source->sha256,$hash))) return 'ipm_failed';
        if ($linked) return $source && (int)$source->bytes === $bytes && EvidenceIntegrity::matches($stream,(string)$source->sha256,$bytes) ? 'ipm_link_ok' : 'ipm_failed';
        if ($hash !== null) return EvidenceIntegrity::matches($stream,$hash,$bytes) ? 'ipm_hash_ok' : 'ipm_failed';
        $read=0;
        while (!feof($stream)) {
            $chunk=fread($stream,65536);
            if ($chunk===false || ($chunk==='' && !feof($stream))) return 'ipm_failed';
            $read+=strlen($chunk);
            if ($read>$bytes) return 'ipm_failed';
        }
        return $read===$bytes ? 'ipm_legacy_unverified' : 'ipm_failed';
    }
}

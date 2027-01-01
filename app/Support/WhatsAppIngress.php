<?php
namespace App\Support;

/** Pure validation layer; does not persist or authorize a report. */
final class WhatsAppIngress {
    public static function authentic(string $body, string $signature, string $secret): bool {
        return $secret !== '' && hash_equals('sha256='.hash_hmac('sha256', $body, $secret), $signature);
    }
    public static function location(array $message): ?array {
        if (($message['type'] ?? null) !== 'location' || !is_array($message['location'] ?? null)) return null;
        $p = $message['location'];
        $lat = $p['latitude'] ?? null; $lon = $p['longitude'] ?? null;
        if ((!is_int($lat) && !is_float($lat)) || (!is_int($lon) && !is_float($lon))) return null;
        if (!is_finite((float)$lat) || !is_finite((float)$lon) || abs($lat)>90 || abs($lon)>180) return null;
        return ['lat'=>(float)$lat,'lon'=>(float)$lon,'source'=>'whatsapp_shared_pin'];
    }
}

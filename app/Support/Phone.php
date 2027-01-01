<?php

namespace App\Support;

/** Nomor ponsel Indonesia dinormalkan ke format WhatsApp (62…) dan dicari lewat HMAC. */
final class Phone
{
    public static function normalize(?string $value): ?string
    {
        $digits = preg_replace('/[\s().-]+/', '', trim((string) $value));
        $digits = preg_replace('/^(\+62|62|0)/', '', $digits, 1, $n);
        if ($n !== 1 || ! preg_match('/^8[0-9]{7,11}$/D', $digits)) {
            return null;
        }

        return '62'.$digits;
    }

    public static function digest(#[\SensitiveParameter] string $normalized): string
    {
        return hash_hmac('sha256', 'silisda:phone:v1:'.$normalized, NikIndex::configuredKey());
    }

    public static function mask(?string $value): string
    {
        return $value ? str_repeat('•', max(0, strlen($value) - 4)).substr($value, -4) : '—';
    }
}

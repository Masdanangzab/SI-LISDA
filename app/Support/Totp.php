<?php

namespace App\Support;

/** TOTP RFC 6238 (SHA-1, 6 digit, 30 detik), cocok dengan aplikasi autentikator umum. */
final class Totp
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function secret(): string
    {
        return implode('', array_map(fn () => self::ALPHABET[random_int(0, 31)], range(1, 32)));
    }

    public static function code(#[\SensitiveParameter] string $secret, int $step): string
    {
        $bits = '';
        foreach (str_split($secret) as $c) {
            $bits .= str_pad(decbin(strpos(self::ALPHABET, $c)), 5, '0', STR_PAD_LEFT);
        }
        $key = implode('', array_map(fn ($b) => chr(bindec($b)), str_split(substr($bits, 0, intdiv(strlen($bits), 8) * 8), 8)));
        $h = hash_hmac('sha1', pack('J', $step), $key, true);
        $o = ord($h[19]) & 15;

        return str_pad((string) ((unpack('N', substr($h, $o, 4))[1] & 0x7FFFFFFF) % 1000000), 6, '0', STR_PAD_LEFT);
    }

    /** Mengembalikan langkah waktu yang cocok, atau null. Langkah yang sudah terpakai ditolak. */
    public static function verify(#[\SensitiveParameter] string $secret, string $code, ?int $lastStep = null, ?int $now = null): ?int
    {
        $step = intdiv($now ?? time(), 30);
        foreach ([0, -1, 1] as $d) {
            if ($step + $d > (int) $lastStep && hash_equals(self::code($secret, $step + $d), $code)) {
                return $step + $d;
            }
        }

        return null;
    }

    public static function uri(#[\SensitiveParameter] string $secret, string $account): string
    {
        return 'otpauth://totp/'.rawurlencode('SI-LISDA:'.$account).'?secret='.$secret.'&issuer=SI-LISDA';
    }
}

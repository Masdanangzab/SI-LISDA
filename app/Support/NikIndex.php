<?php
namespace App\Support;

final class NikIndex
{
    public static function key(#[\SensitiveParameter] mixed $value): string
    {
        $key = is_string($value) && str_starts_with($value, 'base64:') ? base64_decode(substr($value, 7), true) : false;
        if ($key === false || strlen($key) !== 32) {
            throw new \RuntimeException('Kunci indeks NIK belum valid.');
        }
        return $key;
    }
    public static function digest(#[\SensitiveParameter] string $nik, #[\SensitiveParameter] string $key): string
    {
        if (!preg_match('/\A[0-9]{16}\z/', $nik)) throw new \InvalidArgumentException('Format NIK tidak valid.');
        return hash_hmac('sha256', 'silisda:nik:v1:'.$nik, $key);
    }
    public static function fingerprint(#[\SensitiveParameter] string $key): string
    {
        return hash_hmac('sha256', 'silisda:nik:key-check:v1', $key);
    }
    public static function configuredKey(): string
    {
        $key = self::key(config('silisda.nik_index_key'));
        $stored = \Illuminate\Support\Facades\DB::table('silisda_nik_index_state')->where('id', 1)->value('fingerprint');
        if (!is_string($stored) || !hash_equals($stored, self::fingerprint($key))) {
            throw new \RuntimeException('Kunci indeks NIK tidak cocok dengan database.');
        }
        return $key;
    }
}

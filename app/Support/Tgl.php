<?php

namespace App\Support;

use Carbon\Carbon;

/** Tanggal untuk dibaca orang: 1 Jan 2027 dan 1 Jan 2027, 18.21. */
final class Tgl
{
    public static function d(mixed $v, string $empty = '—'): string
    {
        return $v ? Carbon::parse($v)->translatedFormat('j M Y') : $empty;
    }

    public static function dt(mixed $v, string $empty = '—'): string
    {
        return $v ? Carbon::parse($v)->translatedFormat('j M Y, H.i') : $empty;
    }
}

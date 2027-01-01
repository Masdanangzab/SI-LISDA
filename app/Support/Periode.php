<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Pilihan bulan dan tahun untuk semua menu. Daftar tahun mengikuti data dan tanggal berjalan, jadi tidak pernah habis. */
final class Periode
{
    public const BULAN = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    public const AHEAD = 5;

    /** @return list<int> dari tahun data tertua sampai lima tahun ke depan */
    public static function years(?int $selected = null): array
    {
        $now = (int) now()->year;
        $first = once(fn () => (int) substr((string) DB::table('silisda_records')->min('record_date'), 0, 4));
        $years = range(max(2000, min($first ?: $now, $now)), $now + self::AHEAD);
        if ($selected && ! in_array($selected, $years, true)) {
            $years[] = $selected;
            sort($years);
        }

        return $years;
    }

    /** @return array{0:string,1:string} tanggal awal dan akhir bulan, atau setahun penuh bila bulan kosong */
    public static function range(int $year, ?int $month): array
    {
        $d = CarbonImmutable::create($year, $month ?: 1, 1);

        return [$d->toDateString(), ($month ? $d->endOfMonth() : $d->endOfYear())->toDateString()];
    }

    /** @return array{0:?int,1:?int} tahun dan bulan bila rentang tepat sebulan atau setahun penuh */
    public static function match(?string $from, ?string $to): array
    {
        if (! preg_match('/^(\d{4})-(\d{2})-\d{2}$/', (string) $from, $m)) {
            return [null, null];
        }
        foreach ([(int) $m[2], null] as $month) {
            if ($month !== 0 && ($month === null || $month <= 12) && self::range((int) $m[1], $month) === [$from, $to]) {
                return [(int) $m[1], $month];
            }
        }

        return [null, null];
    }
}

<?php

namespace App\Http\Middleware;

use App\Support\Periode;
use Closure;
use Illuminate\Http\Request;

/** Mengubah pilihan bulan dan tahun pada saringan menjadi from, to, dan month yang sudah dipakai semua halaman. */
final class PilihanPeriode
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethod('GET') && ($request->query->has('tahun') || $request->query->has('bulan'))) {
            $opt = ['options' => ['min_range' => 2000, 'max_range' => 9999]];
            $year = filter_var($request->query('tahun'), FILTER_VALIDATE_INT, $opt) ?: null;
            $month = filter_var($request->query('bulan'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 12]]) ?: null;
            $request->query->remove('tahun');
            $request->query->remove('bulan');
            if ($year || $month) {
                $year ??= (int) now()->year;
                [$from, $to] = Periode::range($year, $month);
                $request->query->add(['from' => $from, 'to' => $to] + ($month ? ['month' => sprintf('%04d-%02d', $year, $month)] : []));
            }
        }

        return $next($request);
    }
}

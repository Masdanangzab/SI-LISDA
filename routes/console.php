<?php

use Illuminate\Support\Facades\Schedule;

// Sebagian hosting bersama hanya mengizinkan cron tiap 6 menit. Semua menit di bawah harus kelipatan 6.

if (config('silisda_v3.automation_enabled')) {
    Schedule::command('silisda:refresh-alerts')->dailyAt('07:00')->withoutOverlapping(30);
}
// Denyut untuk halaman Kesiapan peluncuran: membuktikan cron benar-benar berjalan.
Schedule::call([\App\Support\Readiness::class, 'beat'])->everyMinute();
Schedule::command('silisda:posyandu-reminder')->dailyAt('07:30')->withoutOverlapping(30);
Schedule::command('silisda:wa-recover')->cron('*/6 * * * *')->withoutOverlapping(10);
Schedule::command('silisda:retention')->dailyAt('01:30')->withoutOverlapping(60);
Schedule::command('sanctum:prune-expired --hours=24')->daily();

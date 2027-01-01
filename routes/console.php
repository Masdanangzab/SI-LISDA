<?php

use Illuminate\Support\Facades\Schedule;

if (config('silisda_v3.automation_enabled')) {
    Schedule::command('silisda:refresh-alerts')->dailyAt('07:00')->withoutOverlapping(30);
}
// Denyut untuk halaman Kesiapan peluncuran: membuktikan cron benar-benar berjalan.
Schedule::call([\App\Support\Readiness::class, 'beat'])->everyMinute();
Schedule::command('silisda:posyandu-reminder')->dailyAt('07:30')->withoutOverlapping(30);
Schedule::command('silisda:wa-recover')->everyTenMinutes()->withoutOverlapping(10);
Schedule::command('silisda:retention')->dailyAt('01:30')->withoutOverlapping(60);
Schedule::command('sanctum:prune-expired --hours=24')->daily();

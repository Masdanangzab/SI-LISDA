<?php

namespace App\Console\Commands;

use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Mulai tanggal 25 untuk bulan berjalan dan tanggal 3 sampai 7 untuk bulan lalu; satu kali per operator per masa. */
class PosyanduReminder extends Command
{
    protected $signature = 'silisda:posyandu-reminder';

    protected $description = 'Ingatkan operator desa dan akun Posyandu yang belum mencatat laporan kegiatan kader Posyandu.';

    public function handle(): int
    {
        $now = CarbonImmutable::now();
        if ($now->day < 25 && ($now->day < 3 || $now->day > 7)) {
            return self::SUCCESS;
        }
        $late = $now->day < 25;
        $month = ($late ? $now->subMonthNoOverflow() : $now)->startOfMonth();
        $title = 'Laporan kegiatan kader Posyandu '.$month->locale('id')->translatedFormat('F Y').($late ? ' belum ada. Segera lengkapi.' : ' belum dicatat.');
        $users = DB::table('users')->whereIn('role', ['desa', 'posyandu'])->where('active', true)
            ->whereNotIn('village_id', DB::table('silisda_records')->where('module', 'posyandu')->whereNull('archived_at')->where('verify_status', '<>', 'ditolak')->whereBetween('record_date', [$month->toDateString(), $month->endOfMonth()->toDateString()])->select('village_id'))
            ->whereNotIn('id', DB::table('silisda_notifications')->where('title', $title)->select('user_id'))->pluck('id');
        foreach ($users->chunk(200) as $part) {
            DB::table('silisda_notifications')->insert($part->map(fn ($u) => ['user_id' => $u, 'level' => $late ? 'penting' : 'info', 'title' => $title, 'link' => 'posyandu/rekap?month='.$month->format('Y-m'), 'created_at' => now()])->values()->all());
        }
        $this->info($users->count().' pengingat dikirim.');

        return self::SUCCESS;
    }
}

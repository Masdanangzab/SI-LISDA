<?php

namespace Database\Seeders;

use App\Support\Ipm;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Membuka penilaian IPM pertama dengan instrumen bawaan. Penilaian berikutnya dibuka dari menu IPM. */
class IpmSeeder extends Seeder
{
    public function run(): void
    {
        $instrument = config('ipm');
        if (! is_array($instrument) || count(Ipm::indicators($instrument)) !== 28) {
            throw new \RuntimeException('Master instrumen tidak lengkap');
        }
        if (! DB::table('silisda_ipm_reports')->exists()) {
            DB::table('silisda_ipm_reports')->insert(['year' => now()->year, 'instrument_version' => $instrument['versi'], 'instrument_snapshot' => json_encode($instrument, JSON_THROW_ON_ERROR), 'status' => 'draft', 'created_at' => now(), 'updated_at' => now()]);
        }
    }
}

<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class Ipm2026Seeder extends Seeder
{
    public function run(): void {
        $instrument=config('ipm2026');
        if (!is_array($instrument) || count(\App\Support\Ipm2026::indicators($instrument))!==28) throw new \RuntimeException('Master instrumen tidak lengkap');
        DB::table('silisda_ipm_reports')->insertOrIgnore(['year'=>2026,'instrument_version'=>'2026-v1.0','instrument_snapshot'=>json_encode($instrument,JSON_THROW_ON_ERROR),'status'=>'draft','created_at'=>now(),'updated_at'=>now()]);
    }
}

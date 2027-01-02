<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Nomor registrasi menjadi kode wilayah Kemendagri, tahun pendaftaran, dan nomor urut per desa/kelurahan. */
return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $codes = DB::table('villages')->pluck('code', 'id');
            $seq = [];
            foreach (DB::table('members')->orderBy('id')->lazyById(500, 'id') as $m) {
                $n = $seq[$m->village_id] = ($seq[$m->village_id] ?? 0) + 1;
                DB::table('members')->where('id', $m->id)->update(['reg_no' => sprintf('%s.%s.%04d', $codes[$m->village_id], substr((string) ($m->created_at ?? now()), 0, 4), $n)]);
            }
            foreach ($seq as $village => $n) {
                DB::table('silisda_sequences')->updateOrInsert(['name' => 'reg:'.$village], ['value' => $n]);
            }
        });
    }

    public function down(): void
    {
        DB::transaction(function () {
            $codes = DB::table('villages')->pluck('code', 'id');
            foreach (DB::table('members')->lazyById(500, 'id') as $m) {
                DB::table('members')->where('id', $m->id)->update(['reg_no' => 'SLM-'.str_replace('.', '', substr($codes[$m->village_id], 0, 13)).'-'.str_pad((string) $m->id, 6, '0', STR_PAD_LEFT)]);
            }
            DB::table('silisda_sequences')->where('name', 'like', 'reg:%')->delete();
        });
    }
};

<?php
use App\Support\NikIndex;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{Crypt, DB, Schema};

return new class extends Migration {
    public function up(): void
    {
        $key = NikIndex::key(config('silisda.nik_index_key'));
        // Existing installations require explicit offline maintenance approval.
        if (DB::table('members')->exists() && (!app()->isDownForMaintenance() || getenv('SILISDA_NIK_MIGRATION_APPROVED') !== 'YES')) {
            throw new RuntimeException('Migrasi NIK memerlukan pemeliharaan dan persetujuan eksplisit.');
        }
        // MySQL DDL is not transactional. Empty state table is safe to reuse after failure.
        if (!Schema::hasTable('silisda_nik_index_state')) {
            Schema::create('silisda_nik_index_state', function (Blueprint $t) {
                $t->unsignedTinyInteger('id')->primary();
                $t->char('fingerprint', 64);
            });
        }
        DB::transaction(function () use ($key) {
            $state = DB::table('silisda_nik_index_state')->where('id', 1)->lockForUpdate()->first();
            if ($state) {
                if (!hash_equals($state->fingerprint, NikIndex::fingerprint($key))) throw new RuntimeException('Kunci indeks berbeda.');
                return;
            }
            try {
                DB::table('members')->select('id','nik')->orderBy('id')->chunkById(200, function ($rows) use ($key) {
                    foreach ($rows as $row) {
                        $digest = NikIndex::digest(Crypt::decryptString($row->nik), $key);
                        DB::table('members')->where('id', $row->id)->update(['nik_hash'=>$digest]);
                    }
                });
                DB::table('silisda_nik_index_state')->insert(['id'=>1,'fingerprint'=>NikIndex::fingerprint($key)]);
                DB::table('silisda_audit')->insert(['user_id'=>null,'action'=>'nik_index_migrated','resource'=>'member','resource_id'=>null,'created_at'=>now()]);
            } catch (Throwable $e) {
                // Do not attach SQL bindings or decrypted identifiers to logs.
                throw new RuntimeException('Migrasi indeks NIK gagal; transaksi dibatalkan. Periksa data secara privat.');
            }
        });
    }
    public function down(): void
    {
        throw new RuntimeException('Rollback indeks NIK wajib melalui pemulihan backup terverifikasi.');
    }
};

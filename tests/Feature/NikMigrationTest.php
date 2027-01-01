<?php
namespace Tests\Feature;

use App\Support\NikIndex;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Crypt, DB};
use Tests\TestCase;

/** Synthetic fixtures only; never run on an operational database. */
class NikMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_rehash_and_failure_are_atomic(): void
    {
        $this->assertSame('testing', app()->environment());
        if (DB::connection()->getDriverName() !== 'sqlite') {
            $this->markTestSkipped('Migrasi ini menolak basis data server tanpa prosedur persetujuan; diuji pada SQLite.');
        }
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $migration = require database_path('migrations/2026_12_22_000009_separate_nik_index_key.php');
        $district = DB::table('districts')->insertGetId(['code'=>'TEST-M','name'=>'Uji']);
        $village = DB::table('villages')->insertGetId(['district_id'=>$district,'code'=>'TEST-M1','name'=>'Uji','type'=>'desa']);
        $key = NikIndex::key(config('silisda.nik_index_key'));
        $nik = '0000000000000001';
        $ids = [];
        foreach ([1,2] as $i) {
            $ids[] = DB::table('members')->insertGetId(['village_id'=>$village,'name'=>'Sintetis','gender'=>'L','nik'=>Crypt::encryptString($nik),'nik_hash'=>str_repeat((string)$i,64),'card_token'=>(string)\Illuminate\Support\Str::uuid()]);
        }
        DB::table('silisda_nik_index_state')->delete();
        $audit = DB::table('silisda_audit')->count();
        $before = DB::table('members')->orderBy('id')->pluck('nik_hash')->all();
        $old = getenv('SILISDA_NIK_MIGRATION_APPROVED');
        app()->maintenanceMode()->activate([]);
        putenv('SILISDA_NIK_MIGRATION_APPROVED=YES');
        try {
            try { $migration->up(); $this->fail('Duplikasi historis harus ditolak'); }
            catch (\RuntimeException $e) { $this->assertStringContainsString('transaksi dibatalkan', $e->getMessage()); }
            $this->assertSame($before, DB::table('members')->orderBy('id')->pluck('nik_hash')->all());
            $this->assertDatabaseCount('silisda_nik_index_state',0);
            $this->assertDatabaseCount('silisda_audit',$audit);
            DB::table('members')->where('id',$ids[1])->update(['nik'=>Crypt::encryptString('0000000000000002')]);
            $migration->up();
            $this->assertSame(NikIndex::digest($nik,$key), DB::table('members')->where('id',$ids[0])->value('nik_hash'));
            $this->assertSame(NikIndex::fingerprint($key), DB::table('silisda_nik_index_state')->value('fingerprint'));
            $this->assertDatabaseCount('silisda_audit',$audit+1);
            $migration->up();
            $this->assertDatabaseCount('silisda_audit',$audit+1);
        } finally {
            app()->maintenanceMode()->deactivate();
            putenv($old === false ? 'SILISDA_NIK_MIGRATION_APPROVED' : 'SILISDA_NIK_MIGRATION_APPROVED='.$old);
        }
    }
}

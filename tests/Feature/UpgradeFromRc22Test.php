<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\NikIndex;
use App\Support\Phone;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Basis data dengan skema RC22 dan data sintetis dinaikkan ke skema terbaru. */
class UpgradeFromRc22Test extends TestCase
{
    protected function tearDown(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            Artisan::call('migrate:fresh', ['--force' => true]);
        }
        parent::tearDown();
    }

    public function test_rc22_rows_survive_and_stay_usable(): void
    {
        $this->assertSame('testing', app()->environment());
        $old = array_values(array_filter(array_map('basename', glob(database_path('migrations/*.php'))), fn ($f) => $f < '2027' && ! str_contains($f, 'personal_access_tokens')));
        $this->assertCount(13, $old);
        Artisan::call('migrate:fresh', ['--force' => true, '--path' => array_map(fn ($f) => 'database/migrations/'.$f, $old)]);

        $t = ['created_at' => now(), 'updated_at' => now()];
        $d = DB::table('districts')->insertGetId(['code' => 'LAMA-1', 'name' => 'Kecamatan Lama'] + $t);
        $v = DB::table('villages')->insertGetId(['district_id' => $d, 'code' => 'LAMA-1A', 'name' => 'Desa Lama', 'type' => 'desa'] + $t);
        $u = DB::table('users')->insertGetId(['name' => 'Petugas Lama', 'email' => 'lama@example.test', 'password' => bcrypt('x'), 'role' => 'kabupaten', 'active' => true] + $t);
        $key = NikIndex::key(config('silisda.nik_index_key'));
        $nik = fn (int $n) => '99'.str_pad((string) $n, 14, '0', STR_PAD_LEFT);
        $members = [];
        foreach (['0812-0000-0001', '081200000001', 'bukan nomor', null] as $i => $phone) {
            $members[] = DB::table('members')->insertGetId(['village_id' => $v, 'name' => 'Anggota Lama '.$i, 'nik' => Crypt::encryptString($nik($i)), 'nik_hash' => NikIndex::digest($nik($i), $key), 'gender' => 'L', 'phone' => $phone ? Crypt::encryptString($phone) : null, 'card_token' => (string) Str::uuid()] + $t);
        }
        $records = [];
        foreach ([['kegiatan', ['jenis' => 'patroli', 'peserta' => 7]], ['aduan', ['verifikasi' => 'terverifikasi']], ['aduan', ['verifikasi' => 'menunggu']], ['kedaruratan', ['status' => 'selesai']], ['poskamling', ['lat' => -3.4, 'lon' => 115.9, 'kondisi' => 'baik']]] as $i => [$module, $details]) {
            $records[] = DB::table('silisda_records')->insertGetId(['village_id' => $v, 'module' => $module, 'title' => 'Catatan lama '.$i, 'record_date' => '2026-11-0'.($i + 1), 'details' => json_encode($details)] + $t);
        }
        $doc = DB::table('silisda_documents')->insertGetId(['village_id' => $v, 'record_id' => $records[0], 'created_by' => $u, 'year' => 2026, 'title' => 'Bukti lama', 'category' => 'laporan', 'path' => 'silisda/lama.pdf', 'sha256' => str_repeat('a', 64), 'bytes' => 10] + $t);
        $a = DB::table('silisda_assignments')->insertGetId(['village_id' => $v, 'created_by' => $u, 'title' => 'Penugasan lama', 'duty_date' => '2026-11-10', 'location' => 'Balai'] + $t);
        DB::table('silisda_attendance')->insert(['assignment_id' => $a, 'member_id' => $members[0], 'recorded_by' => $u] + $t);
        DB::table('silisda_public_reports')->insert(['village_id' => $v, 'tracking_hash' => str_repeat('b', 64), 'category' => 'lainnya', 'description' => Crypt::encryptString('aduan')] + $t);
        $tables = ['districts', 'villages', 'users', 'members', 'silisda_records', 'silisda_documents', 'silisda_assignments', 'silisda_attendance', 'silisda_public_reports'];
        $counts = fn () => array_map(fn ($x) => DB::table($x)->count(), $tables);
        $before = $counts();
        $details = DB::table('silisda_records')->orderBy('id')->pluck('details')->map(fn ($x) => json_decode($x, true))->all();

        $this->assertSame(0, Artisan::call('migrate', ['--force' => true]), Artisan::output());

        $this->assertSame($before, $counts());
        $this->assertSame($details, DB::table('silisda_records')->orderBy('id')->pluck('details')->map(fn ($x) => json_decode($x, true))->all());
        $rows = DB::table('silisda_records')->orderBy('id')->get();
        $this->assertSame(['SL-2026-000001', 'SL-2026-000002', 'SL-2026-000003', 'SL-2026-000004', 'SL-2026-000005'], $rows->pluck('report_no')->all());
        $this->assertSame(['menunggu', 'terverifikasi', 'menunggu', 'menunggu', 'menunggu'], $rows->pluck('verify_status')->all());
        $this->assertSame([null, 'tercatat', 'tercatat', 'selesai', null], $rows->pluck('handling_status')->all());
        $this->assertEqualsWithDelta(-3.4, (float) $rows[4]->lat, 0.00001);
        $this->assertSame(7, (int) $rows[0]->personnel);
        $this->assertSame($u, (int) DB::table('silisda_documents')->where('id', $doc)->value('created_by'));
        // Nomor sah mendapat indeks; nomor ganda dan nomor tidak sah menunggu perbaikan petugas.
        $this->assertSame([Phone::digest(Phone::normalize('081200000001')), null, null, null], DB::table('members')->orderBy('id')->pluck('phone_hash')->all());
        $this->assertSame($nik(0), Crypt::decryptString(DB::table('members')->where('id', $members[0])->value('nik')));

        $this->actingAs(User::findOrFail($u));
        foreach (['/', '/anggota', '/anggota/'.$members[0], ...array_map(fn ($id) => '/laporan/'.$id, $records)] as $url) {
            $this->get($url)->assertOk();
        }
    }
}

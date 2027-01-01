<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsSatlinmas;
use Tests\TestCase;

/** Fitur yang diadopsi dari SIM Linmas: pembaruan data mandiri, kelompok rentan, dan laporan pemilihan. */
class SimLinmasTest extends TestCase
{
    use BuildsSatlinmas, RefreshDatabase;

    public function test_member_profile_changes_need_operator_approval(): void
    {
        $this->region();
        $id = $this->member($this->a, ['occupation' => 'Lama', 'address' => 'Alamat lama']);
        $me = $this->memberUser($id);
        $desa = $this->user('desa', $this->a);
        $row = fn () => DB::table('members')->where('id', $id)->first();
        $before = $row();
        $this->actingAs($me)->post('/portal/data-saya', ['phone' => 'bukan nomor'])->assertSessionHasErrors('phone');
        $this->post('/portal/data-saya', ['occupation' => 'Lama'])->assertSessionHasErrors('phone');
        $this->post('/portal/data-saya', ['address' => 'Alamat rahasia baru', 'occupation' => 'Petani', 'name' => 'Ganti Nama'])->assertSessionHasNoErrors();
        $q = DB::table('silisda_profile_requests')->sole();
        $this->assertStringNotContainsString('rahasia', $q->payload);
        $this->assertSame('Lama', $row()->occupation);
        $this->post("/anggota/usulan/$q->id", ['status' => 'disetujui'])->assertForbidden();

        $this->actingAs($this->user('desa', $this->b))->get('/anggota/usulan')->assertOk()->assertDontSee('Petani');
        $this->post("/anggota/usulan/$q->id", ['status' => 'disetujui'])->assertNotFound();

        $n = DB::table('silisda_notifications')->where('user_id', $desa->id)->value('id');
        $this->actingAs($desa)->get('/notifikasi/'.$n)->assertRedirect('/anggota/usulan');
        $this->get('/anggota/usulan')->assertOk()->assertSee('Petani')->assertSee('Alamat lama')->assertDontSee('Ganti Nama');
        $this->post("/anggota/usulan/$q->id", ['status' => 'ditolak'])->assertSessionHasErrors('note');
        $this->post("/anggota/usulan/$q->id", ['status' => 'disetujui'])->assertSessionHasNoErrors();
        $after = $row();
        $this->assertSame('Petani', $after->occupation);
        $this->assertSame('Alamat rahasia baru', Crypt::decryptString($after->address));
        $this->assertSame([$before->name, $before->nik_hash, $before->phone_hash, $before->wa_registered_at, $before->village_id], [$after->name, $after->nik_hash, $after->phone_hash, $after->wa_registered_at, $after->village_id]);
        $this->assertNull(DB::table('silisda_profile_requests')->value('payload'));
        $this->post("/anggota/usulan/$q->id", ['status' => 'disetujui'])->assertStatus(409);
        $this->actingAs($me)->get('/portal/data-saya')->assertOk()->assertSee('Disetujui');
    }

    public function test_vulnerable_groups_recap_uses_latest_verified_data(): void
    {
        $this->region();
        $desa = $this->user('desa', $this->a);
        $data = fn (int $n, string $on) => ['title' => 'Data rentan', 'record_date' => $on, 'details' => ['lansia' => $n, 'disabilitas' => 1, 'ibu_hamil' => 2, 'balita' => 3, 'lainnya' => 0, 'sumber' => 'Pendataan uji']];
        $old = $this->report($desa, $this->a, $data(10, now()->subDays(3)->toDateString()), 'rentan');
        $new = $this->report($desa, $this->a, $data(20, now()->subDays(2)->toDateString()), 'rentan');
        $this->report($desa, $this->a, $data(99, now()->subDay()->toDateString()), 'rentan');
        $this->actingAs($this->user('verifikator'));
        foreach ([$old, $new] as $r) {
            $this->post("/laporan/$r->id/verifikasi", ['status' => 'terverifikasi', 'note' => 'Sesuai bukti.'])->assertSessionHasNoErrors();
        }
        $rows = collect($this->get('/rekap?kind=rentan')->assertOk()->viewData('rows'))->keyBy(0);
        $this->assertSame([20, 1, 2, 3, 0], array_slice($rows['Desa UJI-1A'], 2, 5));
        $this->assertSame('Belum ada', $rows['Desa UJI-1B'][7]);
    }

    public function test_election_reports_follow_the_same_flow(): void
    {
        $this->region();
        $r = $this->report($this->user('kepala_pelaksana', $this->a), $this->a, ['title' => 'TPS uji', 'details' => ['pemilihan' => 'pilkades', 'tahap' => 'pemungutan_suara', 'jenis' => 'pengamanan_TPS', 'tps' => 3, 'petugas' => 6, 'uraian' => 'Tertib.']], 'pemilu');
        $this->assertSame('menunggu', $r->verify_status);
        $this->get('/modul/pemilu')->assertOk()->assertSee('Pengamanan TPS');
        $this->post('/modul/pemilu/simpan', $this->activity($this->a, ['details' => ['pemilihan' => 'lain']]))->assertSessionHasErrors('details.pemilihan');
    }
}

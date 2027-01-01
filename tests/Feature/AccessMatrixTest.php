<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsSatlinmas;
use Tests\TestCase;

class AccessMatrixTest extends TestCase
{
    use BuildsSatlinmas, RefreshDatabase;

    public function test_reports_and_members_stay_inside_region(): void
    {
        $this->region();
        $ra = $this->report($this->user('desa', $this->a), $this->a);
        $ma = $this->member($this->a);
        $outsiders = [$this->user('desa', $this->b), $this->user('kepala_pelaksana', $this->c), $this->user('kecamatan', null, DB::table('villages')->where('id', $this->c)->value('district_id'))];
        foreach ($outsiders as $u) {
            $this->actingAs($u);
            foreach (["/laporan/$ra->id", "/laporan/$ra->id/pdf", "/modul/kegiatan/$ra->id/edit", "/anggota/$ma", "/anggota/$ma/edit", "/anggota/$ma/foto"] as $url) {
                $this->assertContains($this->get($url)->getStatusCode(), [403, 404], $u->role.' '.$url);
            }
            $this->get('/laporan')->assertOk()->assertDontSee($ra->report_no);
            $this->getJson('/gis/data')->assertOk()->assertJsonCount(0, 'points');
            $this->assertContains($this->post("/modul/kegiatan/simpan/$ra->id", $this->activity($this->a))->getStatusCode(), [403, 404]);
            $this->assertContains($this->post("/modul/kegiatan/$ra->id/arsip")->getStatusCode(), [403, 404]);
        }
        $this->actingAs($this->user('kecamatan', null, $this->district))->get("/laporan/$ra->id")->assertOk();
        $this->actingAs($this->user('kabupaten'))->get("/laporan/$ra->id")->assertOk();
    }

    public function test_read_only_roles_cannot_write(): void
    {
        $this->region();
        $r = $this->report($this->user('desa', $this->a), $this->a);
        $m = $this->member($this->a);
        foreach (['pimpinan', 'auditor', 'verifikator'] as $role) {
            $this->actingAs($this->user($role));
            $this->post('/modul/kegiatan/simpan', $this->activity($this->a))->assertForbidden();
            $this->post("/modul/kegiatan/$r->id/arsip")->assertForbidden();
            $this->post('/anggota/simpan', [])->assertForbidden();
            $this->post('/kta/terbitkan', ['members' => [$m]])->assertForbidden();
            $this->post('/admin/akun', [])->assertForbidden();
        }
        $this->actingAs($this->user('pimpinan'))->get('/anggota')->assertForbidden();
        $this->get('/admin/audit')->assertForbidden();
        $this->actingAs($this->user('auditor'))->get('/admin/audit')->assertOk();
        $this->assertDatabaseCount('silisda_records', 1);
    }

    public function test_kepala_pelaksana_limited_to_operational_modules(): void
    {
        $this->region();
        $this->actingAs($this->user('kepala_pelaksana', $this->a));
        $this->get('/modul/kegiatan/tambah')->assertOk();
        foreach (['anggaran', 'kebijakan', 'sarpras'] as $m) {
            $this->get("/modul/$m/tambah")->assertForbidden();
        }
        $this->post('/anggota/simpan', [])->assertForbidden();
    }

    public function test_invalid_or_inactive_accounts_are_denied(): void
    {
        $this->region();
        $this->actingAs($this->user('desa'))->get('/laporan')->assertForbidden();
        $this->actingAs($this->user('tak_dikenal'))->get('/laporan')->assertForbidden();
        // Peran anggota tanpa tautan anggota, dan petugas yang ditautkan ke anggota, sama-sama ditolak.
        $this->actingAs($this->user('anggota'))->get('/portal')->assertForbidden();
        $u = $this->user('admin');
        $u->forceFill(['member_id' => $this->member($this->a)])->save();
        $this->actingAs($u)->get('/admin')->assertForbidden();
        $off = User::factory()->create(['role' => 'admin', 'active' => false]);
        $this->actingAs($off)->get('/admin')->assertForbidden();
    }

    public function test_member_cannot_reach_staff_pages_or_other_members(): void
    {
        $this->region();
        $m = $this->member($this->a);
        $other = $this->member($this->a);
        $staff = $this->report($this->user('desa', $this->a), $this->a);
        $this->actingAs($this->memberUser($m));
        foreach (['/laporan', "/laporan/$staff->id", '/anggota', "/anggota/$other", '/gis', '/rekap', '/admin', '/ruang-kendali', '/modul/kegiatan'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->get("/portal/laporan/$staff->id")->assertNotFound();
        $this->get("/anggota/$other/foto")->assertNotFound();
        $this->get('/')->assertRedirect('/portal');
    }

    public function test_guest_is_sent_to_login(): void
    {
        foreach (['/', '/laporan', '/portal', '/gis/data', '/admin'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        $this->getJson('/gis/data')->assertUnauthorized();
    }
}

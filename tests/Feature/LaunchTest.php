<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Readiness;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Concerns\BuildsSatlinmas;
use Tests\TestCase;

class LaunchTest extends TestCase
{
    use BuildsSatlinmas, RefreshDatabase;

    public function test_front_page_is_public_without_slogan_or_private_data(): void
    {
        $this->region();
        $this->member($this->a);
        $this->get('/')->assertOk()->assertSee('silisda-hero')->assertSee('2 kecamatan')->assertDontSee('BerAKSI')->assertDontSee('Anggota Uji');
        $this->actingAs($this->user('kabupaten'))->get('/')->assertOk()->assertSee('Ringkasan')->assertDontSee('BerAKSI');
        $u = $this->user('kabupaten');
        $u->forceFill(['must_change_password' => true])->save();
        $this->actingAs($u)->get('/')->assertRedirect('/akun');
    }

    public function test_bulk_accounts_work_once_and_force_a_new_password(): void
    {
        $this->region();
        $this->user('desa', $this->a);
        $this->actingAs($this->user('kabupaten'))->post('/admin/akun-wilayah', ['kind' => 'desa', 'domain' => 'contoh.go.id'])->assertForbidden();
        $admin = $this->user('admin');
        $this->actingAs($admin)->post('/admin/akun-wilayah', ['kind' => 'desa', 'domain' => 'bukan domain'])->assertSessionHasErrors('domain');
        $r = $this->post('/admin/akun-wilayah', ['kind' => 'desa', 'domain' => 'contoh.go.id'])->assertOk();
        $path = tempnam(sys_get_temp_dir(), 'akun');
        copy($r->baseResponse->getFile()->getPathname(), $path);
        $rows = IOFactory::createReader('Xlsx')->load($path)->getActiveSheet()->toArray();
        unlink($path);
        $rows = array_values(array_filter($rows, fn ($x) => str_contains((string) ($x[2] ?? ''), '@')));
        $this->assertCount(2, $rows);
        foreach ($rows as $x) {
            $u = User::where('email', $x[2])->firstOrFail();
            $this->assertTrue(Hash::check($x[3], $u->password));
            $this->assertTrue((bool) $u->must_change_password);
            $this->assertSame('desa', $u->role);
        }
        $this->assertSame(14, strlen($rows[0][3]));
        $this->assertNotSame($rows[0][3], $rows[1][3]);
        $this->post('/admin/akun-wilayah', ['kind' => 'desa', 'domain' => 'contoh.go.id'])->assertStatus(409);
        $this->actingAs(User::where('email', $rows[0][2])->first())->get('/')->assertRedirect('/akun');
        $this->assertSame(1, DB::table('silisda_audit')->where('action', 'bulk_created')->count());
    }

    public function test_readiness_reports_real_state(): void
    {
        $this->region();
        $this->actingAs($this->user('admin'));
        $state = fn () => collect(Readiness::checks(request()))->pluck('state', 'name');
        $this->assertSame('wajib', $state()['Tugas terjadwal']);
        Readiness::beat();
        $this->assertSame('baik', $state()['Tugas terjadwal']);
        $this->travel(15)->minutes();
        $this->assertSame('wajib', $state()['Tugas terjadwal']);
        $this->assertSame('wajib', $state()['Mode aplikasi']);
        User::factory()->create(['email' => 'x@contoh.test', 'active' => true]);
        $this->assertSame('wajib', $state()['Akun contoh']);
        $this->assertSame([2 << 20, 1 << 30, PHP_INT_MAX], array_map([Readiness::class, 'bytes'], ['2M', '1G', '0']));
        $this->get('/admin/kesiapan')->assertOk()->assertDontSee((string) config('app.key'));
        $this->actingAs($this->user('kabupaten'))->get('/admin/kesiapan')->assertForbidden();
    }
}

<?php

namespace Tests\Feature;

use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Concerns\BuildsSatlinmas;
use Tests\TestCase;

class SecurityApiTest extends TestCase
{
    use BuildsSatlinmas, RefreshDatabase;

    public function test_totp_matches_rfc6238_vectors(): void
    {
        // Vektor RFC 6238 (SHA-1, 8 digit) dipotong menjadi 6 digit terakhir.
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';
        foreach ([59 => '287082', 1111111109 => '081804', 1234567890 => '005924', 20000000000 => '353130'] as $t => $code) {
            $this->assertSame($code, Totp::code($secret, intdiv($t, 30)));
        }
        $step = Totp::verify($secret, '287082', null, 59);
        $this->assertSame(1, $step);
        $this->assertNull(Totp::verify($secret, '287082', $step, 59), 'kode tidak dapat dipakai ulang');
    }

    public function test_login_with_second_factor(): void
    {
        $u = $this->user('kabupaten');
        $this->actingAs($u)->get('/akun')->assertOk();
        $secret = session('totp_setup');
        $this->post('/akun/verifikasi-dua-langkah', ['code' => Totp::code($secret, intdiv(time(), 30)), 'current_password' => 'password'])->assertSessionHasNoErrors();
        $this->assertNotSame($secret, DB::table('users')->where('id', $u->id)->value('totp_secret'));
        $this->post('/logout');
        $this->post('/login', ['email' => $u->email, 'password' => 'password'])->assertRedirect('/login/verifikasi');
        $this->assertGuest();
        $this->get('/laporan')->assertRedirect('/login');
        $this->post('/login/verifikasi', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->travel(60)->seconds();
        $this->post('/login/verifikasi', ['code' => Totp::code($secret, intdiv(time(), 30) + 1)]);
        $this->assertAuthenticatedAs($u);
    }

    public function test_mfa_can_be_enforced_per_role(): void
    {
        config(['silisda.mfa_roles' => ['admin']]);
        $this->actingAs($this->user('admin'))->get('/laporan')->assertRedirect('/akun');
        $this->actingAs($this->user('kabupaten'))->get('/laporan')->assertOk();
    }

    public function test_login_rate_limit_and_audit(): void
    {
        $u = $this->user('admin');
        foreach (range(1, 5) as $_) {
            $this->post('/login', ['email' => $u->email, 'password' => 'salah'])->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => $u->email, 'password' => 'password'])->assertStatus(429);
        $this->assertSame(5, DB::table('silisda_audit')->where('action', 'login_failed')->where('resource_id', $u->id)->count());
    }

    public function test_security_headers(): void
    {
        $r = $this->get('/login')->assertOk();
        $csp = $r->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("script-src 'self' 'nonce-", $csp);
        $this->assertStringNotContainsString("script-src 'self' 'unsafe-inline'", $csp);
        $r->assertHeader('X-Frame-Options', 'DENY')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', $r->headers->get('Cache-Control'));
    }

    public function test_sql_and_script_input_is_treated_as_text(): void
    {
        $this->region();
        $u = $this->user('desa', $this->a);
        $r = $this->report($u, $this->a, ['title' => '<script>alert(1)</script>']);
        $this->get("/laporan/$r->id")->assertOk()->assertDontSee('<script>alert(1)</script>', false);
        $this->get('/laporan?q='.urlencode("' OR 1=1 --"))->assertOk()->assertDontSee($r->report_no);
        $this->get('/laporan?q='.urlencode('%'))->assertOk()->assertDontSee($r->report_no);
        $this->get('/laporan?village[]=1')->assertRedirect();
    }

    public function test_api_scopes_region_and_personal_data(): void
    {
        $this->region();
        $desa = $this->user('desa', $this->a);
        $r = $this->report($desa, $this->a);
        $far = $this->report($this->user('desa', $this->c), $this->c);
        foreach ([$r, $far] as $x) {
            $this->actingAs($this->user('verifikator'))->post("/laporan/$x->id/verifikasi", ['status' => 'terverifikasi', 'note' => 'Sesuai']);
        }
        app('auth')->forgetGuards();
        $this->getJson('/api/v1/laporan')->assertUnauthorized();
        $token = $desa->createToken('uji', ['laporan:baca'])->plainTextToken;
        $json = $this->withToken($token)->getJson('/api/v1/laporan')->assertOk()->assertJsonCount(1, 'data')->json('data.0');
        $this->assertSame($r->report_no, $json['nomor']);
        $this->assertEqualsCanonicalizing(['nomor', 'modul', 'kategori', 'tanggal', 'kode_wilayah', 'personel', 'lat', 'lon', 'sumber'], array_keys($json));
        $this->withToken($token)->getJson('/api/v1/statistik')->assertForbidden();
        $this->assertDatabaseHas('silisda_audit', ['action' => 'api_read', 'user_id' => $desa->id]);
        app('auth')->forgetGuards();
        $desa->forceFill(['active' => false])->save();
        $this->withToken($token)->getJson('/api/v1/laporan')->assertForbidden();
    }

    public function test_member_api_login_and_submission(): void
    {
        $this->region();
        $u = $this->memberUser($this->member($this->a));
        $admin = $this->user('admin');
        $this->postJson('/api/v1/masuk', ['email' => $admin->email, 'password' => 'password', 'device' => 'x'])->assertUnauthorized();
        $token = $this->postJson('/api/v1/masuk', ['email' => $u->email, 'password' => 'password', 'device' => 'Ponsel'])->assertOk()->json('token');
        $data = ['category' => 'patroli', 'client_uuid' => (string) Str::uuid(), 'text' => 'Patroli dari aplikasi', 'occurred_at' => now()->toDateTimeString(), 'personnel' => 2, 'lat' => -3.4, 'lon' => 115.6];
        $send = fn () => $this->withToken($token)->post('/api/v1/laporan', $data + ['attachments' => [$this->pdf('api')]], ['Accept' => 'application/json']);
        $no = $send()->assertCreated()->json('nomor');
        $send()->assertOk()->assertJson(['nomor' => $no]);
        $this->withToken($token)->getJson('/api/v1/laporan-saya')->assertOk()->assertJsonPath('data.0.report_no', $no);
        $this->withToken($token)->getJson('/api/v1/laporan')->assertForbidden();
        $this->assertSame('api', DB::table('silisda_records')->sole()->source);
    }

    public function test_public_complaint_end_to_end(): void
    {
        $this->region();
        $this->get('/layanan-masyarakat')->assertNotFound();
        config(['ultimate.public_intake' => true]);
        $photo = UploadedFile::fake()->createWithContent('a.jpg', $this->jpeg(3));
        $page = $this->post('/layanan-masyarakat', ['village_id' => $this->a, 'category' => 'ketertiban', 'description' => 'Keributan di dekat pasar', 'contact' => 'Kontak Rahasia 0800', 'photo' => $photo, 'lat' => -3.4, 'lon' => 115.6])->assertOk();
        preg_match('#<code>(\w{48})</code>#', $page->getContent(), $m);
        $p = DB::table('silisda_public_reports')->sole();
        $this->assertStringNotContainsString('Rahasia', $p->contact);
        $this->assertStringNotContainsString('pasar', $p->description);
        $this->post('/layanan-masyarakat/status', ['token' => $m[1]])->assertSee('Menunggu pemeriksaan');
        $this->actingAs($this->user('kabupaten'))->post("/ultimate/public-queue/$p->id", ['decision' => 'rejected'])->assertForbidden();
        $this->actingAs($this->user('admin'))->post("/ultimate/public-queue/$p->id", ['decision' => 'accepted', 'summary' => 'Keributan dekat pasar', 'priority' => 'tinggi'])->assertSessionHasNoErrors();
        $r = DB::table('silisda_records')->sole();
        $this->assertSame(['publik', 'aduan', 'tinggi', 'menunggu'], [$r->source, $r->module, $r->priority, $r->verify_status]);
        $this->assertSame('Kontak Rahasia 0800', Crypt::decryptString($r->reporter));
        $this->assertSame(1, DB::table('silisda_documents')->where('record_id', $r->id)->count());
        $this->assertSame([], Storage::disk('local')->files('public-intake'));
        $this->post('/layanan-masyarakat/status', ['token' => $m[1]])->assertSee('Diteruskan ke petugas');
    }

    public function test_index_weights_need_second_person(): void
    {
        $w = ['activity' => 30, 'participation' => 20, 'posts' => 10, 'administration' => 15, 'training' => 10, 'followup' => 10, 'freshness' => 5];
        $admin = $this->user('admin');
        $this->actingAs($admin)->post('/indeks/bobot', ['version' => 'v2', 'note' => 'Rapat uji', 'weights' => ['activity' => 31] + $w])->assertSessionHasErrors('weights');
        $this->post('/indeks/bobot', ['version' => 'v2', 'note' => 'Rapat uji', 'weights' => $w])->assertSessionHasNoErrors();
        $id = DB::table('silisda_index_configs')->value('id');
        $this->post("/indeks/bobot/$id/setujui")->assertForbidden();
        $this->actingAs($this->user('kabupaten'))->post("/indeks/bobot/$id/setujui")->assertForbidden();
        $this->actingAs($this->user('pimpinan'))->post("/indeks/bobot/$id/setujui")->assertSessionHasNoErrors();
        $this->assertSame('v2', \App\Support\IksRubric::active()['version']);
    }

    public function test_purged_evidence_keeps_record_but_not_file(): void
    {
        $this->region();
        $r = $this->report($this->user('desa', $this->a), $this->a);
        $d = DB::table('silisda_documents')->where('record_id', $r->id)->sole();
        $this->post("/ultimate/evidence/$d->id/purge", ['reason' => 'Melewati masa simpan'])->assertForbidden();
        $this->actingAs($this->user('admin'))->post("/ultimate/evidence/$d->id/purge", ['reason' => 'Melewati masa simpan'])->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($d->path);
        $this->get("/ultimate/evidence/$d->id")->assertStatus(410);
        $this->artisan('silisda:retention')->assertSuccessful();
    }

    public function test_assignment_checkin_only_on_duty_date(): void
    {
        $this->region();
        $m = $this->member($this->a);
        $this->actingAs($this->user('kabupaten'));
        foreach ([0, 1] as $d) {
            $this->post('/ultimate/assignments', ['village_id' => $this->a, 'title' => 'Tugas '.$d, 'duty_date' => now()->addDays($d)->toDateString(), 'location' => 'Balai'])->assertSessionHasNoErrors();
            $id = DB::table('silisda_assignments')->max('id');
            $this->post("/ultimate/assignments/$id/attendance", ['member_id' => $m, 'presence' => 'planned']);
            $this->post("/ultimate/assignments/$id/status", ['status' => 'issued'])->assertSessionHasNoErrors();
        }
        [$today, $next] = DB::table('silisda_assignments')->orderBy('id')->pluck('id')->all();
        $this->actingAs($this->memberUser($m));
        $this->post("/portal/penugasan/$next/hadir")->assertStatus(409);
        $this->post("/portal/penugasan/$today/hadir", ['lat' => -3.4, 'lon' => 115.6])->assertSessionHasNoErrors();
        $this->post("/portal/penugasan/$today/hadir")->assertStatus(409);
        $this->assertDatabaseHas('silisda_attendance', ['assignment_id' => $today, 'presence' => 'present']);
    }

    public function test_rate_limits_are_separate_per_feature(): void
    {
        $this->actingAs($this->user('admin'));
        foreach (range(1, 12) as $_) {
            $this->getJson('/ruang-kendali/data')->assertOk();
        }
        $this->get('/rekap/unduh/xlsx?kind=desa&period=bulanan')->assertOk();
        foreach (range(1, 9) as $_) {
            $this->get('/rekap/unduh/xlsx?kind=desa&period=bulanan')->assertOk();
        }
        $this->get('/rekap/unduh/xlsx?kind=desa&period=bulanan')->assertStatus(429);
    }

    public function test_operational_pages_read_coordinates_and_status_from_record_columns(): void
    {
        $this->region();
        $r = (object) ['details' => '{"kondisi":"baik"}', 'lat' => '-3.4', 'lon' => '115.6', 'verify_status' => 'menunggu'];
        $d = \App\Support\DataQuality::details($r);
        $this->assertSame([], \App\Support\DataQuality::recordFlags('poskamling', $d));
        $this->assertSame(['pending_complaint'], \App\Support\DataQuality::recordFlags('aduan', $d));
    }
}

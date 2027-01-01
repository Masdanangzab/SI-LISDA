<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Concerns\BuildsSatlinmas;
use Tests\TestCase;

class ReportFlowTest extends TestCase
{
    use BuildsSatlinmas, RefreshDatabase;

    private function portal(array $extra = []): array
    {
        return $extra + ['category' => 'ronda_malam', 'client_uuid' => (string) Str::uuid(), 'text' => 'Ronda malam berjalan aman', 'occurred_at' => now()->subHour()->format('Y-m-d\TH:i'), 'personnel' => 4, 'lat' => -3.41, 'lon' => 115.61];
    }

    public function test_gps_is_required_for_activities_and_validated(): void
    {
        $this->region();
        $this->actingAs($this->user('desa', $this->a));
        foreach ([['lat' => null, 'lon' => null], ['lat' => -3.4, 'lon' => null], ['lat' => 91, 'lon' => 115], ['lat' => 'abc', 'lon' => 115]] as $bad) {
            $this->post('/modul/kegiatan/simpan', $bad + $this->activity($this->a) + ['attachments' => [$this->pdf()]])->assertSessionHasErrors('lat');
        }
        $this->assertDatabaseCount('silisda_records', 0);
        $r = $this->report($this->user('desa', $this->a), $this->a);
        $this->assertSame('tanpa_batas', $r->loc_flag);
        $this->assertMatchesRegularExpression('/^SL-\d{4}-000001$/', $r->report_no);
    }

    public function test_point_outside_boundary_is_flagged_but_kept(): void
    {
        $this->region();
        $path = \App\Support\Boundary::path();
        $this->assertFileDoesNotExist($path, 'Berkas batas asli tidak boleh ditimpa oleh tes');
        @mkdir(dirname($path), 0775, true);
        $sq = [[115.5, -3.5], [115.7, -3.5], [115.7, -3.3], [115.5, -3.3], [115.5, -3.5]];
        file_put_contents($path, json_encode(['features' => [['properties' => ['code' => 'UJI-1A'], 'geometry' => ['type' => 'Polygon', 'coordinates' => [$sq]]]]]));
        try {
            $u = $this->user('desa', $this->a);
            $this->assertSame('sesuai', $this->report($u, $this->a)->loc_flag);
            $out = $this->report($u, $this->a, ['lat' => -2.0]);
            $this->assertSame('di_luar', $out->loc_flag);
            $this->assertEqualsWithDelta(-2.0, $out->lat, 0.000001);
            $this->getJson('/gis/batas')->assertJsonCount(1, 'features');
        } finally {
            unlink($path);
        }
    }

    public function test_verification_separation_of_duties_and_statistics(): void
    {
        $this->region();
        $maker = $this->user('desa', $this->a);
        $checker = $this->user('kecamatan', null, $this->district);
        $r = $this->report($maker, $this->a);
        $ok = ['status' => 'terverifikasi', 'note' => 'Sesuai bukti'];
        $this->post("/laporan/$r->id/verifikasi", $ok)->assertForbidden();
        $this->actingAs($this->user('kepala_pelaksana', $this->a))->post("/laporan/$r->id/verifikasi", $ok)->assertForbidden();
        $this->actingAs($this->user('desa', $this->b))->post("/laporan/$r->id/verifikasi", $ok)->assertNotFound();
        $feed = fn () => $this->actingAs($checker)->getJson('/ruang-kendali/data')->json('metrics');
        $this->assertSame([0, 1], [$feed()['Kegiatan terverifikasi'], $feed()['Menunggu verifikasi']]);
        $this->actingAs($checker)->post("/laporan/$r->id/verifikasi", $ok)->assertSessionHasNoErrors();
        $this->assertSame([1, 0], [$feed()['Kegiatan terverifikasi'], $feed()['Menunggu verifikasi']]);
        $this->post("/laporan/$r->id/verifikasi", $ok)->assertStatus(409);
        // Perubahan isi membatalkan hasil pemeriksaan dan tersimpan pada riwayat.
        $this->actingAs($maker)->post("/modul/kegiatan/simpan/$r->id", $this->activity($this->a, ['title' => 'Judul baru']))->assertSessionHasNoErrors();
        $this->assertSame('menunggu', DB::table('silisda_records')->where('id', $r->id)->value('verify_status'));
        $change = json_decode(DB::table('silisda_record_revisions')->where('action', 'diubah')->value('changes'), true);
        $this->assertSame('Judul baru', $change['title']['sesudah']);
        $this->assertSame('Patroli uji', $change['title']['sebelum']);
    }

    public function test_portal_report_reaches_same_table_and_appears_in_linked_menus(): void
    {
        $this->region();
        $m = $this->member($this->a);
        $this->actingAs($this->memberUser($m));
        $data = $this->portal(['attachments' => [$this->pdf('portal')]]);
        $this->post('/portal/lapor', $data)->assertRedirect('/portal');
        // Pengiriman ulang dari antrean luring dengan kunci yang sama tidak menggandakan laporan.
        $this->post('/portal/lapor', ['attachments' => [$this->pdf('portal')]] + $data, ['Accept' => 'application/json'])->assertOk()->assertJson(['created' => false]);
        $r = DB::table('silisda_records')->sole();
        $this->assertSame(['portal', 'kegiatan', $m, $this->a, 'menunggu'], [$r->source, $r->module, (int) $r->member_id, (int) $r->village_id, $r->verify_status]);
        $this->assertDatabaseCount('silisda_documents', 1);
        $this->get("/portal/laporan/$r->id")->assertOk()->assertSee('Ronda malam berjalan aman');
        $this->actingAs($this->user('desa', $this->a));
        foreach (['/modul/kegiatan', '/modul/poskamling', '/laporan'] as $menu) {
            $this->get($menu)->assertOk()->assertSee($r->report_no);
        }
        $this->get('/modul/aduan')->assertOk()->assertDontSee($r->report_no);
    }

    public function test_portal_rules_and_foreign_client_key(): void
    {
        $this->region();
        $this->actingAs($this->memberUser($this->member($this->a)));
        $this->post('/portal/lapor', $this->portal(['lat' => null, 'lon' => null]))->assertSessionHasErrors(['lat', 'attachments']);
        $this->post('/portal/lapor', $this->portal(['occurred_at' => now()->addDay()->toDateTimeString(), 'attachments' => [$this->pdf()]]))->assertSessionHasErrors('occurred_at');
        $this->post('/portal/lapor', $this->portal(['category' => 'darurat', 'lat' => null, 'lon' => null]))->assertSessionHasNoErrors();
        $uuid = DB::table('silisda_records')->value('client_uuid');
        $this->actingAs($this->memberUser($this->member($this->b)))->post('/portal/lapor', $this->portal(['client_uuid' => $uuid, 'attachments' => [$this->pdf('x')]]))->assertStatus(409);
        $this->assertSame('tinggi', DB::table('silisda_records')->sole()->priority);
    }

    public function test_followup_cannot_go_backwards_and_needs_evidence_to_close(): void
    {
        $this->region();
        $u = $this->user('desa', $this->a);
        $this->actingAs($u)->post('/modul/kedaruratan/simpan', ['village_id' => $this->a, 'title' => 'Banjir uji', 'record_date' => now()->toDateString(), 'priority' => 'kritis', 'reporter' => 'Pelapor Rahasia', 'details' => ['jenis' => 'bencana', 'status' => 'tercatat']])->assertSessionHasNoErrors();
        $r = DB::table('silisda_records')->sole();
        $this->assertStringNotContainsString('Rahasia', $r->reporter);
        $go = fn ($s, $x = []) => $this->actingAs($u)->post("/laporan/$r->id/tindak-lanjut", $x + ['status' => $s, 'note' => 'Catatan']);
        $go('dikoordinasikan')->assertSessionHasNoErrors();
        $go('tercatat')->assertStatus(409);
        $go('selesai')->assertSessionHasErrors('attachments');
        $go('selesai', ['attachments' => [$this->pdf()]])->assertSessionHasNoErrors();
        $go('selesai')->assertStatus(409);
        $this->assertDatabaseCount('silisda_followups', 2);
        // Identitas pelapor hanya untuk kabupaten dan tercatat pada audit.
        $this->post("/laporan/$r->id/pelapor")->assertNotFound();
        $this->get("/laporan/$r->id")->assertDontSee('Pelapor Rahasia');
        $this->actingAs($this->user('kabupaten'))->post("/laporan/$r->id/pelapor")->assertSessionHas('reveal', 'Identitas pelapor: Pelapor Rahasia');
        $this->assertDatabaseHas('silisda_audit', ['action' => 'reporter_viewed', 'resource_id' => $r->id]);
    }

    public function test_urgent_report_notifies_county(): void
    {
        $this->region();
        $county = $this->user('kabupaten');
        $foreign = $this->user('desa', $this->c);
        $this->actingAs($this->memberUser($this->member($this->a)))->post('/portal/lapor', $this->portal(['category' => 'darurat']))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('silisda_notifications', ['user_id' => $county->id, 'level' => 'penting']);
        $this->assertDatabaseMissing('silisda_notifications', ['user_id' => $foreign->id]);
        $n = DB::table('silisda_notifications')->where('user_id', $county->id)->value('id');
        $this->actingAs($foreign)->get("/notifikasi/$n")->assertNotFound();
        $this->actingAs($county)->get("/notifikasi/$n")->assertRedirect();
    }

    public function test_video_evidence_and_disguised_files(): void
    {
        $this->region();
        $mp4 = UploadedFile::fake()->createWithContent('v.mp4', "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom".str_repeat("\0", 64));
        $this->actingAs($this->user('desa', $this->a))->post('/modul/kegiatan/simpan', $this->activity($this->a) + ['attachments' => [$mp4]])->assertSessionHasNoErrors();
        $php = UploadedFile::fake()->createWithContent('foto.jpg', '<?php echo 1;');
        $this->post('/modul/kegiatan/simpan', $this->activity($this->a) + ['attachments' => [$php]])->assertSessionHasErrors();
        $this->assertCount(1, Storage::disk('local')->allFiles());
    }

    public function test_training_certificate_requires_verified_record_and_presence(): void
    {
        $this->region();
        $m = $this->member($this->a);
        $maker = $this->user('desa', $this->a);
        $r = $this->report($maker, $this->a, ['details' => ['jenis' => 'pelatihan', 'peserta' => 1]], 'kapasitas');
        $this->post("/laporan/$r->id/peserta", ['members' => [$m], 'presence' => 'hadir', 'competency' => 'P3K'])->assertSessionHasNoErrors();
        $this->post("/laporan/$r->id/peserta", ['members' => [$this->member($this->c)], 'presence' => 'hadir'])->assertNotFound();
        $p = DB::table('silisda_participants')->value('id');
        $this->post("/laporan/$r->id/peserta/$p/sertifikat")->assertStatus(409);
        $this->actingAs($this->user('verifikator'))->post("/laporan/$r->id/verifikasi", ['status' => 'terverifikasi', 'note' => 'Sesuai']);
        $pdf = $this->actingAs($maker)->post("/laporan/$r->id/peserta/$p/sertifikat")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $no = DB::table('silisda_participants')->value('certificate_no');
        $this->post("/laporan/$r->id/peserta/$p/sertifikat")->assertOk();
        $this->assertSame($no, DB::table('silisda_participants')->value('certificate_no'));
        $this->post("/laporan/$r->id/peserta/$p/hapus")->assertStatus(409);
    }

    public function test_asset_distribution_cannot_exceed_stock(): void
    {
        $this->region();
        $r = $this->report($this->user('desa', $this->a), $this->a, ['details' => ['jenis' => 'Rompi', 'jumlah' => 10, 'kondisi' => 'baik', 'sumber' => 'pengadaan']], 'sarpras');
        $move = ['kind' => 'distribusi', 'moved_on' => now()->toDateString(), 'to_village_id' => $this->a];
        $this->post("/laporan/$r->id/barang", $move + ['quantity' => 7])->assertSessionHasNoErrors();
        $this->post("/laporan/$r->id/barang", $move + ['quantity' => 4])->assertStatus(422);
        $this->assertDatabaseCount('silisda_asset_moves', 1);
    }
}

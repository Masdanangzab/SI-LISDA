<?php

namespace Tests\Feature;

use App\Jobs\ProcessWhatsAppSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsSatlinmas;
use Tests\TestCase;

/** Jalur penuh webhook → percakapan → laporan, dengan Graph API tiruan. Bukan uji terhadap akun Meta asli. */
class WhatsAppFlowTest extends TestCase
{
    use BuildsSatlinmas, RefreshDatabase;

    private int $n = 0;

    private string $phone = '';

    private int $memberId;

    private bool $mediaFails = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->region();
        config(['whatsapp.enabled' => true, 'whatsapp.account_id' => '100', 'whatsapp.phone_number_id' => '200', 'whatsapp.app_secret' => 'rahasia-uji', 'whatsapp.access_token' => 'token-uji', 'whatsapp.verify_token' => 'verifikasi-uji']);
        $this->memberId = $this->member($this->a);
        $this->phone = Crypt::decryptString(DB::table('members')->where('id', $this->memberId)->value('phone'));
        Http::preventStrayRequests();
        Http::fake(function ($request) {
            $url = $request->url();
            if (str_ends_with($url, '/messages')) {
                return Http::response(['messages' => [['id' => 'wamid.out']]]);
            }
            preg_match('/media-(\d+)/', $url, $m);
            $body = $this->jpeg((int) $m[1]);
            if (str_contains($url, 'lookaside.fbsbx.com')) {
                return Http::response($body);
            }

            return $this->mediaFails ? Http::response([], 500) : Http::response(['url' => 'https://lookaside.fbsbx.com/media-'.$m[1], 'mime_type' => 'image/jpeg', 'file_size' => strlen($body), 'sha256' => hash('sha256', $body)]);
        });
    }

    private function envelope(array $message, ?string $id = null, ?string $from = null): string
    {
        $message += ['from' => $from ?? $this->phone, 'id' => $id ?? 'wamid.'.++$this->n, 'timestamp' => (string) now()->timestamp];

        return json_encode(['object' => 'whatsapp_business_account', 'entry' => [['id' => '100', 'changes' => [['field' => 'messages', 'value' => ['messaging_product' => 'whatsapp', 'metadata' => ['phone_number_id' => '200', 'display_phone_number' => '1'], 'messages' => [$message]]]]]]]);
    }

    private function hook(string $body, ?string $signature = null)
    {
        return $this->call('POST', '/api/whatsapp/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => $signature ?? 'sha256='.hash_hmac('sha256', $body, 'rahasia-uji')], $body);
    }

    private function say(string $text): void
    {
        $this->hook($this->envelope(['type' => 'text', 'text' => ['body' => $text]]))->assertOk();
    }

    private function photo(int $n): void
    {
        $this->hook($this->envelope(['type' => 'image', 'image' => ['id' => 'media-'.$n, 'mime_type' => 'image/jpeg', 'sha256' => 'x']]))->assertOk();
    }

    private function location(): void
    {
        $this->hook($this->envelope(['type' => 'location', 'location' => ['latitude' => -3.42, 'longitude' => 115.62]]))->assertOk();
    }

    private function lastReply(): string
    {
        $sent = collect(Http::recorded())->map(fn ($p) => $p[0])->filter(fn ($r) => str_ends_with($r->url(), '/messages'))->last();
        $d = $sent->data();

        return $d['text']['body'] ?? $d['interactive']['body']['text'] ?? '';
    }

    public function test_handshake_and_signature(): void
    {
        $this->get('/api/whatsapp/webhook?hub.mode=subscribe&hub.verify_token=verifikasi-uji&hub.challenge=4242')->assertOk()->assertSee('4242');
        $this->get('/api/whatsapp/webhook?hub.mode=subscribe&hub.verify_token=salah&hub.challenge=4242')->assertForbidden();
        $body = $this->envelope(['type' => 'text', 'text' => ['body' => 'LAPOR']]);
        $this->hook($body, 'sha256='.str_repeat('0', 64))->assertUnauthorized();
        $this->hook($body, '')->assertUnauthorized();
        // Pesan untuk nomor bisnis lain diabaikan walaupun tanda tangannya sah.
        $this->hook(str_replace('"200"', '"201"', $body))->assertOk();
        $this->assertDatabaseCount('silisda_wa_messages', 0);
        config(['whatsapp.enabled' => false]);
        $this->hook($body)->assertNotFound();
    }

    public function test_full_conversation_creates_one_report_in_main_database(): void
    {
        $this->say('LAPOR');
        $this->say('2');
        $this->say('Ronda malam di sekitar pos, situasi aman');
        $this->say('SEKARANG');
        $this->say('4');
        $this->photo(1);
        $this->photo(2);
        $this->say('LANJUT');
        $this->location();
        $this->assertStringContainsString('Periksa laporan Anda', $this->lastReply());
        $this->assertDatabaseCount('silisda_records', 0);
        $this->say('KIRIM');

        $r = DB::table('silisda_records')->sole();
        $this->assertSame(['whatsapp', 'kegiatan', 'ronda_malam', 4, $this->memberId, $this->a, 'menunggu', 'whatsapp_shared_pin'], [$r->source, $r->module, $r->category, (int) $r->personnel, (int) $r->member_id, (int) $r->village_id, $r->verify_status, $r->loc_source]);
        $this->assertEqualsWithDelta(-3.42, $r->lat, 0.000001);
        $this->assertSame(2, DB::table('silisda_documents')->where('record_id', $r->id)->where('source', 'whatsapp')->count());
        $this->assertStringContainsString($r->report_no, $this->lastReply());
        $this->assertDatabaseCount('silisda_wa_sessions', 0);
        $this->assertSame([], Storage::disk('local')->files('wa-staging'));

        // Petugas melihat laporan yang sama pada menu terkait, lalu hasilnya dikirim balik.
        $this->actingAs($this->user('desa', $this->a));
        foreach (['/laporan', '/modul/kegiatan', '/modul/poskamling'] as $menu) {
            $this->get($menu)->assertSee($r->report_no);
        }
        $this->post("/laporan/$r->id/verifikasi", ['status' => 'terverifikasi', 'note' => 'Bukti jelas'])->assertSessionHasNoErrors();
        $this->assertStringContainsString('Terverifikasi', $this->lastReply());
        $this->say('STATUS '.$r->report_no);
        $this->assertStringContainsString('Bukti jelas', $this->lastReply());
    }

    public function test_replayed_webhook_is_ignored(): void
    {
        $body = $this->envelope(['type' => 'text', 'text' => ['body' => 'LAPOR']], 'wamid.sama');
        $this->hook($body)->assertOk();
        $count = count(Http::recorded());
        $this->hook($body)->assertOk();
        $this->assertDatabaseCount('silisda_wa_messages', 1);
        $this->assertSame($count, count(Http::recorded()));
    }

    public function test_photo_still_downloading_is_attached_after_confirmation(): void
    {
        Queue::fake([\App\Jobs\DownloadWhatsAppMedia::class]);
        $this->say('LAPOR PATROLI — keliling wilayah perbatasan desa');
        $this->say('SEKARANG');
        $this->say('3');
        $this->photo(5);
        $this->say('LANJUT');
        $this->location();
        $this->say('KIRIM');
        $r = DB::table('silisda_records')->sole();
        $this->assertDatabaseCount('silisda_documents', 0);
        (new \App\Jobs\DownloadWhatsAppMedia((int) DB::table('silisda_wa_media')->value('id')))->handle(app(\App\Services\ReportService::class));
        $this->assertSame(1, DB::table('silisda_documents')->where('record_id', $r->id)->count());
        $this->assertSame('terlampir', DB::table('silisda_wa_media')->value('status'));
    }

    public function test_unknown_number_nik_and_cancel(): void
    {
        $this->hook($this->envelope(['type' => 'text', 'text' => ['body' => 'LAPOR']], null, '6281299990000'))->assertOk();
        $this->assertStringContainsString('belum terdaftar', $this->lastReply());
        $this->assertDatabaseCount('silisda_wa_sessions', 0);

        $this->say('LAPOR');
        $this->say('1');
        $this->say('Pelaku NIK 6310 0112 3456 7890 dekat pos');
        $this->assertStringContainsString('jangan kirim NIK', $this->lastReply());
        $this->assertNull(DB::table('silisda_wa_messages')->orderByDesc('id')->value('payload'));
        $this->say('BATAL');
        $this->assertDatabaseCount('silisda_wa_sessions', 0);
        $this->assertDatabaseCount('silisda_records', 0);
    }

    public function test_inactive_member_and_other_members_report_status(): void
    {
        $this->say('LAPOR GANGGUAN: keributan di jalan desa');
        $this->say('SEKARANG');
        $this->say('2');
        $this->say('LEWATI');
        $this->say('LEWATI');
        $this->say('KIRIM');
        $no = DB::table('silisda_records')->sole()->report_no;
        $this->assertSame('aduan', DB::table('silisda_records')->value('module'));
        $other = $this->member($this->b);
        $phone = $this->phone;
        $this->phone = Crypt::decryptString(DB::table('members')->where('id', $other)->value('phone'));
        $this->say('STATUS '.$no);
        $this->assertStringContainsString('tidak ditemukan', $this->lastReply());
        $this->phone = $phone;
        DB::table('members')->where('id', $this->memberId)->update(['active' => false]);
        $this->say('LAPOR');
        $this->assertStringContainsString('belum terdaftar', $this->lastReply());
    }

    public function test_recovery_command_processes_leftover_messages(): void
    {
        Queue::fake([ProcessWhatsAppSender::class]);
        $this->say('LAPOR');
        $this->assertSame('diterima', DB::table('silisda_wa_messages')->value('status'));
        DB::table('silisda_wa_messages')->update(['received_at' => now()->subHour()]);
        $this->artisan('silisda:wa-recover')->assertSuccessful();
        Queue::assertPushed(ProcessWhatsAppSender::class, 2);
    }

    public function test_sender_rate_limit(): void
    {
        config(['whatsapp.sender_per_minute' => 3]);
        foreach (range(1, 5) as $_) {
            $this->say('MENU');
        }
        $this->assertSame(2, DB::table('silisda_wa_messages')->where('status', 'dibatasi')->count());
    }
}

<?php

namespace App\Jobs;

use App\Support\Phone;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

final class SendWhatsAppMessage implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public int $timeout = 40;

    public function __construct(public int $id) {}

    public function backoff(): array
    {
        return [10, 60, 300, 900];
    }

    public function handle(): void
    {
        $row = DB::table('silisda_wa_outbox')->where('id', $this->id)->where('status', 'antre')->first();
        if (! $row || ! config('whatsapp.enabled')) {
            return;
        }
        $p = json_decode(Crypt::decryptString($row->payload), true, 32, JSON_THROW_ON_ERROR);
        $message = $p['message'];
        if (! $this->insideServiceWindow($p['to'])) {
            $template = config('whatsapp.status_template');
            if (! $template || ! $p['report_no']) {
                $this->finish('dilewati', 'Di luar jendela layanan 24 jam dan template belum diatur');

                return;
            }
            $message = ['type' => 'template', 'template' => ['name' => $template, 'language' => ['code' => config('whatsapp.template_language')],
                'components' => [['type' => 'body', 'parameters' => [['type' => 'text', 'text' => $p['report_no']]]]]]];
        }
        DB::table('silisda_wa_outbox')->where('id', $this->id)->increment('attempts');
        $url = rtrim(config('whatsapp.graph_url'), '/').'/'.config('whatsapp.graph_version').'/'.config('whatsapp.phone_number_id').'/messages';
        $response = Http::withToken(config('whatsapp.access_token'))->connectTimeout(5)->timeout(20)->withoutRedirecting()
            ->post($url, ['messaging_product' => 'whatsapp', 'recipient_type' => 'individual', 'to' => $p['to']] + $message);
        if (! $response->successful()) {
            // Hanya kode status yang dicatat; isi respons dapat memuat nomor penerima.
            throw new \RuntimeException('Graph API HTTP '.$response->status());
        }
        $this->finish('terkirim');
    }

    public function failed(?\Throwable $e): void
    {
        DB::table('silisda_wa_outbox')->where('id', $this->id)->where('status', 'antre')
            ->update(['status' => 'gagal', 'error' => mb_substr($e instanceof \RuntimeException ? $e->getMessage() : 'Koneksi gagal', 0, 200)]);
    }

    private function finish(string $status, ?string $error = null): void
    {
        DB::table('silisda_wa_outbox')->where('id', $this->id)->update(['status' => $status, 'error' => $error, 'payload' => null, 'sent_at' => now()]);
    }

    private function insideServiceWindow(string $to): bool
    {
        $last = DB::table('silisda_wa_messages')->where('sender_hash', Phone::digest($to))->max('received_at');

        return $last !== null && now()->diffInHours($last, true) < 23.5;
    }
}

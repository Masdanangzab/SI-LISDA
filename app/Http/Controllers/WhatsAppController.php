<?php

namespace App\Http\Controllers;

use App\Jobs\DownloadWhatsAppMedia;
use App\Jobs\ProcessWhatsAppSender;
use App\Jobs\SendWhatsAppMessage;
use App\Support\Audit;
use App\Support\Phone;
use App\Support\WhatsAppEnvelope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

class WhatsAppController extends Controller
{
    /** Jabat tangan pendaftaran webhook Meta. */
    public function challenge(Request $r)
    {
        $token = config('whatsapp.verify_token');
        abort_unless(config('whatsapp.enabled') && $token !== '' && $r->query('hub_mode') === 'subscribe'
            && is_string($r->query('hub_verify_token')) && hash_equals($token, $r->query('hub_verify_token')), 403);

        return response((string) $r->query('hub_challenge'), 200, ['Content-Type' => 'text/plain']);
    }

    public function receive(Request $r)
    {
        abort_unless(config('whatsapp.enabled'), 404);
        abort_if((int) $r->header('Content-Length') > 1048576, 413);
        try {
            $messages = WhatsAppEnvelope::messages($r->getContent(), (string) $r->header('X-Hub-Signature-256'), config('whatsapp.app_secret'), config('whatsapp.account_id'), config('whatsapp.phone_number_id'));
        } catch (\InvalidArgumentException|\JsonException) {
            abort(401);
        }
        $senders = [];
        foreach ($messages as $m) {
            $hash = Phone::digest($m['sender']);
            $limited = RateLimiter::tooManyAttempts('wa-sender:'.$hash, config('whatsapp.sender_per_minute'));
            $old = $m['timestamp'] < now()->subHours(config('whatsapp.max_age_hours'))->timestamp || $m['timestamp'] > now()->addMinutes(10)->timestamp;
            $new = DB::table('silisda_wa_messages')->insertOrIgnore([
                'message_hash' => hash('sha256', $m['message_id']), 'sender_hash' => $hash, 'type' => $m['type'], 'sent_ts' => $m['timestamp'],
                'payload' => $old || $limited ? null : Crypt::encryptString(json_encode(['sender' => $m['sender'], 'data' => $m['data']], JSON_THROW_ON_ERROR)),
                'status' => $old ? 'kedaluwarsa' : ($limited ? 'dibatasi' : 'diterima'), 'received_at' => now(),
            ]);
            if ($new && ! $old && ! $limited) {
                RateLimiter::hit('wa-sender:'.$hash);
                $senders[$hash] = true;
            }
        }
        foreach (array_keys($senders) as $hash) {
            ProcessWhatsAppSender::dispatch($hash);
        }

        return response()->json(['ok' => true]);
    }

    public function monitor()
    {
        $count = fn (string $t) => DB::table($t)->select('status', DB::raw('count(*) as n'))->groupBy('status')->pluck('n', 'status');
        $counts = ['Pesan masuk' => $count('silisda_wa_messages'), 'Foto' => $count('silisda_wa_media'), 'Balasan' => $count('silisda_wa_outbox')];
        $failed = [
            'pesan' => DB::table('silisda_wa_messages')->where('status', 'gagal')->orderByDesc('id')->limit(30)->get(['id', 'type as label', 'attempts', 'error', 'received_at as at']),
            'foto' => DB::table('silisda_wa_media')->where('status', 'gagal')->where('error', '<>', 'Draf dibatalkan')->orderByDesc('id')->limit(30)->get(['id', 'record_id as label', 'attempts', 'error', 'created_at as at']),
            'balasan' => DB::table('silisda_wa_outbox')->where('status', 'gagal')->orderByDesc('id')->limit(30)->get(['id', DB::raw("'balasan' as label"), 'attempts', 'error', 'created_at as at']),
        ];
        $config = ['Kanal aktif' => config('whatsapp.enabled'), 'WhatsApp Business Account ID' => config('whatsapp.account_id') !== '', 'Phone Number ID' => config('whatsapp.phone_number_id') !== '', 'App secret' => config('whatsapp.app_secret') !== '', 'Access token' => config('whatsapp.access_token') !== '', 'Verify token' => config('whatsapp.verify_token') !== '', 'Template status' => (bool) config('whatsapp.status_template')];
        $registered = DB::table('members')->where('active', true)->whereNotNull('phone_hash')->count();

        return view('admin.whatsapp', compact('counts', 'failed', 'config', 'registered'));
    }

    public function retry(string $kind, int $id)
    {
        $table = ['pesan' => 'silisda_wa_messages', 'foto' => 'silisda_wa_media', 'balasan' => 'silisda_wa_outbox'][$kind];
        $row = DB::table($table)->where('id', $id)->where('status', 'gagal')->first() ?? abort(404);
        abort_if($kind !== 'foto' && $row->payload === null, 409, 'Isi pesan sudah dihapus sesuai retensi.');
        DB::table($table)->where('id', $id)->update(['status' => ['pesan' => 'diterima', 'foto' => 'menunggu', 'balasan' => 'antre'][$kind], 'attempts' => 0, 'error' => null]);
        match ($kind) {
            'pesan' => ProcessWhatsAppSender::dispatch($row->sender_hash),
            'foto' => DownloadWhatsAppMedia::dispatch($id),
            'balasan' => SendWhatsAppMessage::dispatch($id),
        };
        Audit::log('retry_'.$kind, 'whatsapp', $id);

        return back()->with('ok', 'Pemrosesan ulang dijadwalkan.');
    }
}

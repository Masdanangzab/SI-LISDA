<?php

namespace App\Services\WhatsApp;

use App\Jobs\SendWhatsAppMessage;
use App\Support\Phone;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/** Antrean pesan keluar. Kunci dedupe mencegah balasan ganda ketika job diulang. */
final class Outbox
{
    public function text(int $memberId, string $text, string $key, ?string $reportNo = null): void
    {
        $member = DB::table('members')->where('id', $memberId)->where('active', true)->whereNotNull('phone_hash')->first(['phone']);
        $to = $member?->phone ? Phone::normalize(Crypt::decryptString($member->phone)) : null;
        if ($to) {
            $this->send($to, ['type' => 'text', 'text' => ['body' => $text]], $key, $reportNo);
        }
    }

    public function send(string $to, array $message, string $key, ?string $reportNo = null): void
    {
        if (! config('whatsapp.enabled')) {
            return;
        }
        $dedupe = hash('sha256', $to.'|'.$key);
        $new = DB::table('silisda_wa_outbox')->insertOrIgnore([
            'dedupe' => $dedupe,
            'payload' => Crypt::encryptString(json_encode(['to' => $to, 'message' => $message, 'report_no' => $reportNo], JSON_THROW_ON_ERROR)),
            'created_at' => now(),
        ]);
        if ($new) {
            SendWhatsAppMessage::dispatch((int) DB::table('silisda_wa_outbox')->where('dedupe', $dedupe)->value('id'))->afterCommit();
        }
    }
}

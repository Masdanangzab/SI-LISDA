<?php

namespace App\Jobs;

use App\Services\WhatsApp\Conversation;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/** Memproses pesan satu pengirim secara berurutan; baris anggota dikunci agar dua worker tidak bertabrakan. */
final class ProcessWhatsAppSender implements ShouldQueue
{
    use Queueable;

    public const MAX_ATTEMPTS = 5;

    public int $tries = 8;

    public int $timeout = 90;

    public function __construct(public string $senderHash) {}

    public function backoff(): array
    {
        return [5, 30, 120, 600];
    }

    public function handle(Conversation $conversation): void
    {
        for ($i = 0; $i < 200; $i++) {
            $messageId = null;
            try {
                $more = DB::transaction(function () use ($conversation, &$messageId) {
                    $member = DB::table('members')->where('phone_hash', $this->senderHash)->lockForUpdate()->first();
                    $row = DB::table('silisda_wa_messages')->where('sender_hash', $this->senderHash)->where('status', 'diterima')
                        ->orderBy('sent_ts')->orderBy('id')->lockForUpdate()->first();
                    if (! $row) {
                        return false;
                    }
                    $messageId = $row->id;
                    $payload = json_decode(Crypt::decryptString($row->payload), true, 32, JSON_THROW_ON_ERROR);
                    $recordId = $conversation->handle($member, $row, $payload);
                    DB::table('silisda_wa_messages')->where('id', $row->id)->update([
                        'status' => $member && $member->active ? 'diproses' : 'ditolak', 'record_id' => $recordId, 'processed_at' => now(), 'error' => null,
                        // Isi pesan dari nomor yang tidak dikenal tidak disimpan.
                        ...($member && $member->active ? [] : ['payload' => null]),
                    ]);

                    return true;
                });
                if (! $more) {
                    return;
                }
            } catch (\Throwable $e) {
                if ($messageId === null) {
                    throw $e;
                }
                DB::table('silisda_wa_messages')->where('id', $messageId)->update([
                    'attempts' => DB::raw('attempts + 1'), 'error' => class_basename($e),
                ]);
                $dead = DB::table('silisda_wa_messages')->where('id', $messageId)->where('attempts', '>=', self::MAX_ATTEMPTS)->update(['status' => 'gagal', 'processed_at' => now()]);
                if (! $dead) {
                    throw new \RuntimeException('Pesan WhatsApp #'.$messageId.' gagal diproses: '.class_basename($e));
                }
            }
        }
        self::dispatch($this->senderHash);
    }
}

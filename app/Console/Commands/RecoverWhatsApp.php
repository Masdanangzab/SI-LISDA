<?php

namespace App\Console\Commands;

use App\Jobs\DownloadWhatsAppMedia;
use App\Jobs\ProcessWhatsAppSender;
use App\Jobs\SendWhatsAppMessage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Menjadwalkan ulang pekerjaan yang tertinggal, misalnya setelah worker atau server mati. */
final class RecoverWhatsApp extends Command
{
    protected $signature = 'silisda:wa-recover {--minutes=15 : Umur minimal pekerjaan yang dianggap tertinggal}';

    protected $description = 'Pulihkan pesan, foto, dan balasan WhatsApp yang belum selesai diproses';

    public function handle(): int
    {
        if (! config('whatsapp.enabled')) {
            return self::SUCCESS;
        }
        $before = now()->subMinutes(max(1, (int) $this->option('minutes')));
        $senders = DB::table('silisda_wa_messages')->where('status', 'diterima')->where('received_at', '<=', $before)->distinct()->limit(500)->pluck('sender_hash');
        $media = DB::table('silisda_wa_media')->where('status', 'menunggu')->where('updated_at', '<=', $before)->limit(500)->pluck('id');
        $out = DB::table('silisda_wa_outbox')->where('status', 'antre')->where('created_at', '<=', $before)->limit(500)->pluck('id');
        $senders->each(fn ($h) => ProcessWhatsAppSender::dispatch($h));
        $media->each(fn ($i) => DownloadWhatsAppMedia::dispatch((int) $i));
        $out->each(fn ($i) => SendWhatsAppMessage::dispatch((int) $i));
        $this->info("Dijadwalkan ulang: {$senders->count()} pengirim, {$media->count()} foto, {$out->count()} balasan.");

        return self::SUCCESS;
    }
}

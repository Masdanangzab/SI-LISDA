<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class ApplyRetention extends Command
{
    protected $signature = 'silisda:retention';

    protected $description = 'Hapus isi pesan WhatsApp lama dan draf kedaluwarsa; laporkan dokumen yang melewati masa simpan';

    public function handle(): int
    {
        $old = now()->subDays(config('whatsapp.payload_retention_days'));
        $messages = DB::table('silisda_wa_messages')->where('received_at', '<', $old)->whereNotNull('payload')->whereIn('status', ['diproses', 'gagal'])->update(['payload' => null]);
        DB::table('silisda_wa_outbox')->where('created_at', '<', $old)->whereNotNull('payload')->update(['payload' => null]);

        $expired = DB::table('silisda_wa_sessions')->where('expires_at', '<', now()->subHour())->pluck('draft_uuid');
        $files = 0;
        foreach (DB::table('silisda_wa_media')->whereIn('draft_uuid', $expired)->whereNull('record_id')->get(['id', 'path']) as $m) {
            if ($m->path) {
                Storage::disk('local')->delete($m->path);
                $files++;
            }
            DB::table('silisda_wa_media')->where('id', $m->id)->update(['status' => 'gagal', 'path' => null, 'error' => 'Draf kedaluwarsa']);
        }
        DB::table('silisda_wa_sessions')->whereIn('draft_uuid', $expired)->delete();
        DB::table('silisda_notifications')->whereNotNull('read_at')->where('created_at', '<', now()->subMonths(6))->delete();

        // Dokumen laporan tidak dihapus otomatis: keputusan pemusnahan ada pada administrator.
        $docs = DB::table('silisda_documents')->whereNull('purged_at')->where('year', '<', now()->year - config('laporan.retention_years'))->count();
        $this->info("Isi pesan dihapus: $messages; draf kedaluwarsa: {$expired->count()}; foto draf: $files; dokumen melewati masa simpan: $docs.");

        return self::SUCCESS;
    }
}

<?php

namespace App\Services\WhatsApp;

use App\Jobs\DownloadWhatsAppMedia;
use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Percakapan pelaporan. Langkah berikutnya selalu dihitung dari data yang belum terisi,
 * sehingga foto atau lokasi yang datang lebih awal tetap terpakai.
 */
final class Conversation
{
    private object $message;

    private string $to;

    private int $replies = 0;

    public function __construct(private ReportService $reports, private Outbox $outbox) {}

    public function handle(?object $member, object $row, array $payload): ?int
    {
        [$this->message, $this->to, $this->replies] = [$row, $payload['sender'], 0];

        if (! $member || ! $member->active) {
            // Satu balasan per hari untuk nomor tak dikenal, agar bot tidak menjadi sarana spam.
            $this->outbox->send($this->to, self::text('Nomor ini belum terdaftar sebagai anggota Satlinmas aktif di SI-LISDA. Hubungi operator desa/kelurahan Anda untuk pendaftaran. Dalam keadaan darurat hubungi 112.'), 'tak-dikenal:'.now()->toDateString());

            return null;
        }
        $session = $this->session((int) $member->id);
        $type = $row->type;
        $text = trim((string) ($payload['data']['text'] ?? ''));
        $command = mb_strtoupper($text);

        if ($type === 'text') {
            if (preg_match('/(?<!\d)\d{16}(?!\d)/', preg_replace('/[\s.-]+/', '', $text))) {
                $this->reply('Demi keamanan, jangan kirim NIK melalui WhatsApp. Pesan itu tidak dicatat dalam laporan. Silakan kirim ulang tanpa NIK.');
                DB::table('silisda_wa_messages')->where('id', $row->id)->update(['payload' => null]);

                return null;
            }
            if (preg_match('/^STATUS\s+(SL-\d{4}-\d{6})$/', $command, $m)) {
                $this->status((int) $member->id, $m[1]);

                return null;
            }
            if (in_array($command, ['BANTUAN', 'MENU', 'HELP'], true)) {
                $this->help();

                return null;
            }
            if ($command === 'BATAL') {
                if ($session) {
                    $this->discard($session);
                }
                $this->reply($session ? 'Laporan dibatalkan dan drafnya dihapus. Ketik LAPOR untuk memulai lagi.' : 'Tidak ada laporan yang sedang diisi. Ketik LAPOR untuk memulai.');

                return null;
            }
            if (preg_match('/^LAPOR\b\s*(.*)$/su', $command)) {
                if ($session) {
                    $this->reply('Masih ada laporan yang belum selesai. Lanjutkan pengisian di bawah, atau ketik BATAL untuk menghapusnya.');
                    $this->ask($this->draft($session));

                    return null;
                }
                $this->start((int) $member->id, trim(mb_substr($text, 5)));

                return null;
            }
        }
        if (! $session) {
            $this->help();

            return null;
        }

        return $this->fill($member, $session, $type, $payload['data'], $text, $command);
    }

    private function start(int $member, string $rest): void
    {
        $draft = ['category' => null];
        // "LAPOR PATROLI — uraian singkat" mengisi jenis dan uraian sekaligus.
        foreach ($this->categories() as $key => $c) {
            $first = mb_strtoupper(strtok($c['name'], ' '));
            if ($rest !== '' && str_starts_with(mb_strtoupper($rest), $first)) {
                $draft['category'] = $key;
                $tail = trim(preg_replace('/^'.preg_quote($first, '/').'(\s+'.preg_quote(mb_strtoupper(trim(mb_substr($c['name'], mb_strlen($first)))), '/').')?[\s:—–,-]*/iu', '', $rest));
                if (mb_strlen($tail) >= 10) {
                    $draft['text'] = mb_substr($tail, 0, 1800);
                }
                break;
            }
        }
        DB::table('silisda_wa_sessions')->where('member_id', $member)->delete();
        DB::table('silisda_wa_sessions')->insert([
            'member_id' => $member, 'state' => $this->next($draft), 'draft' => $this->seal($draft), 'draft_uuid' => (string) Str::uuid(),
            'expires_at' => now()->addMinutes(config('whatsapp.session_minutes')), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->ask($draft);
    }

    private function fill(object $member, object $session, string $type, array $data, string $text, string $command): ?int
    {
        $draft = $this->draft($session);
        $state = $this->next($draft);

        if ($type === 'image') {
            if (! $draft['category']) {
                $this->reply('Pilih jenis laporan dahulu, lalu kirim ulang fotonya.');
                $this->ask($draft);

                return null;
            }
            $count = DB::table('silisda_wa_media')->where('draft_uuid', $session->draft_uuid)->where('status', '<>', 'gagal')->count();
            if ($count >= config('whatsapp.max_photos')) {
                $this->reply('Batas '.config('whatsapp.max_photos').' foto sudah tercapai. Foto terakhir tidak disimpan.');
            } else {
                $dedupe = hash('sha256', $session->draft_uuid.'|'.$data['media_id']);
                if (DB::table('silisda_wa_media')->insertOrIgnore(['member_id' => $member->id, 'draft_uuid' => $session->draft_uuid, 'media_id' => $data['media_id'], 'dedupe' => $dedupe, 'created_at' => now(), 'updated_at' => now()])) {
                    DownloadWhatsAppMedia::dispatch((int) DB::table('silisda_wa_media')->where('dedupe', $dedupe)->value('id'))->afterCommit();
                    $count++;
                }
                $draft['photos'] = $count;
                $this->reply('Foto '.$count.' diterima.'.($state === 'foto' ? ' Kirim foto lain atau ketik LANJUT.' : ''));
            }
            $this->save($session, $draft);
            if ($state !== 'foto') {
                $this->ask($draft);
            }

            return null;
        }
        if ($type === 'location') {
            if (! $draft['category']) {
                $this->ask($draft);

                return null;
            }
            $draft['lat'] = $data['lat'];
            $draft['lon'] = $data['lon'];
            $draft['loc_at'] = now()->toDateTimeString();
            unset($draft['no_location']);
            $this->reply('Lokasi diterima.');
            $this->save($session, $draft);
            $this->ask($draft);

            return null;
        }
        if ($type !== 'text' || $text === '') {
            $this->reply('Jenis pesan ini belum didukung. Gunakan teks, foto, atau bagikan lokasi.');
            $this->ask($draft);

            return null;
        }

        $optional = in_array($draft['category'], ['gangguan', 'darurat'], true);
        $error = null;
        switch ($state) {
            case 'kategori':
                $pick = $this->pick($text);
                $pick ? $draft['category'] = $pick : $error = 'Pilihan tidak dikenali. Balas dengan nomor jenis laporan.';
                break;
            case 'uraian':
                mb_strlen($text) >= 10 ? $draft['text'] = mb_substr($text, 0, 1800) : $error = 'Uraian terlalu singkat. Tulis minimal 10 huruf.';
                break;
            case 'waktu':
                $at = $this->time($command);
                $at ? $draft['at'] = $at->toDateTimeString() : $error = 'Waktu tidak dikenali atau di luar 30 hari terakhir.';
                break;
            case 'personel':
                ctype_digit($text) && (int) $text >= 1 && (int) $text <= 1000 ? $draft['people'] = (int) $text : $error = 'Tulis jumlah personel dengan angka 1 sampai 1000.';
                break;
            case 'foto':
                if ($command === 'LANJUT' && ($draft['photos'] ?? 0) > 0 || $command === 'LEWATI' && $optional) {
                    $draft['photos_done'] = true;
                } else {
                    $error = 'Kirim minimal satu foto'.($optional ? ', atau ketik LEWATI.' : ', lalu ketik LANJUT.');
                }
                break;
            case 'lokasi':
                if ($command === 'LEWATI' && $optional) {
                    $draft['no_location'] = true;
                } else {
                    $error = 'Lokasi belum diterima. Tekan tombol lampiran, pilih Lokasi, lalu kirim lokasi kegiatan.';
                }
                break;
            case 'konfirmasi':
                if (in_array($command, ['KIRIM', 'YA'], true)) {
                    return $this->submit($member, $session, $draft);
                }
                $error = 'Ketik KIRIM untuk menyimpan laporan, atau BATAL untuk menghapusnya.';
        }
        if ($error) {
            $this->reply($error);
        } else {
            $this->save($session, $draft);
        }
        if (! $error || $state === 'kategori') {
            $this->ask($draft);
        }

        return null;
    }

    private function submit(object $member, object $session, array $draft): ?int
    {
        $c = $this->categories()[$draft['category']];
        $media = DB::table('silisda_wa_media')->where('draft_uuid', $session->draft_uuid)->lockForUpdate()->get();
        $usable = $media->where('status', '<>', 'gagal');
        $optional = in_array($draft['category'], ['gangguan', 'darurat'], true);
        if ($usable->isEmpty() && ! $optional) {
            unset($draft['photos'], $draft['photos_done']);
            $this->save($session, $draft);
            $this->reply('Foto gagal diunduh dari WhatsApp. Mohon kirim ulang foto kegiatan.');
            $this->ask($draft);

            return null;
        }
        $at = CarbonImmutable::parse($draft['at']);
        $details = $c['details'] + [$c['text'] => $draft['text']];
        if (isset($c['people'])) {
            $details[$c['people']] = $draft['people'];
        }
        $stored = $usable->where('status', 'tersimpan');
        try {
            $r = $this->reports->create($c['module'], [
                'village_id' => $member->village_id, 'member_id' => $member->id, 'category' => $draft['category'], 'links' => $c['links'],
                'title' => $c['name'].' — '.$at->format('d/m/Y H.i'), 'record_date' => $at->toDateString(), 'occurred_at' => $at->toDateTimeString(),
                'personnel' => $draft['people'], 'lat' => $draft['lat'] ?? null, 'lon' => $draft['lon'] ?? null,
                'loc_source' => isset($draft['lat']) ? 'whatsapp_shared_pin' : null, 'loc_received_at' => $draft['loc_at'] ?? null,
                'priority' => $c['priority'] ?? null, 'source' => 'whatsapp', 'client_uuid' => $session->draft_uuid, 'details' => $details,
            ], $stored->map(fn ($m) => DownloadWhatsAppMedia::file($m->path, $m))->values()->all(), $stored->count() === $usable->count());
        } catch (ValidationException $e) {
            if (! array_key_exists('attachments', $e->errors())) {
                throw $e;
            }
            $this->dropMedia($session->draft_uuid);
            unset($draft['photos'], $draft['photos_done']);
            $this->save($session, $draft);
            $this->reply('Foto sudah pernah dipakai pada laporan lain atau tidak dapat dibaca. Kirim foto lain dari kegiatan ini.');
            $this->ask($draft);

            return null;
        }
        $paths = $stored->pluck('path')->all();
        DB::table('silisda_wa_media')->whereIn('id', $stored->pluck('id'))->update(['status' => 'terlampir', 'path' => null, 'record_id' => $r['id'], 'updated_at' => now()]);
        DB::table('silisda_wa_media')->whereIn('id', $usable->where('status', 'menunggu')->pluck('id'))->update(['record_id' => $r['id'], 'updated_at' => now()]);
        DB::table('silisda_wa_sessions')->where('id', $session->id)->delete();
        DB::afterCommit(fn () => Storage::disk('local')->delete($paths));
        $this->reply('Laporan diterima dengan nomor '.$r['report_no'].".\nStatus: menunggu verifikasi petugas.\nKetik STATUS ".$r['report_no'].' untuk memeriksa perkembangannya.'
            .($draft['category'] === 'darurat' ? "\nIni bukan layanan darurat. Untuk pertolongan segera hubungi 112." : ''));

        return $r['id'];
    }

    private function next(array $d): string
    {
        return match (true) {
            empty($d['category']) => 'kategori',
            empty($d['text']) => 'uraian',
            empty($d['at']) => 'waktu',
            empty($d['people']) => 'personel',
            empty($d['photos_done']) => 'foto',
            ! isset($d['lat']) && empty($d['no_location']) => 'lokasi',
            default => 'konfirmasi',
        };
    }

    private function ask(array $d): void
    {
        $optional = in_array($d['category'] ?? null, ['gangguan', 'darurat'], true);
        switch ($this->next($d)) {
            case 'kategori':
                $rows = [];
                $i = 0;
                foreach ($this->categories() as $key => $c) {
                    $rows[] = ['id' => (string) ++$i, 'title' => mb_substr($c['name'], 0, 24)];
                }
                $list = implode("\n", array_map(fn ($r) => $r['id'].'. '.$r['title'], $rows));
                $this->send(['type' => 'interactive', 'interactive' => ['type' => 'list', 'body' => ['text' => "Pilih jenis laporan, atau balas dengan nomornya:\n".$list], 'action' => ['button' => 'Pilih jenis', 'sections' => [['title' => 'Jenis laporan', 'rows' => $rows]]]]]);
                break;
            case 'uraian':
                $this->reply('Jenis: '.$this->categories()[$d['category']]['name'].".\nTulis uraian kegiatan atau kejadian. Jangan sertakan NIK atau identitas korban.");
                break;
            case 'waktu':
                $this->reply("Kapan kegiatan berlangsung?\nKetik SEKARANG, atau tulis seperti ".now()->subDay()->format('d-m-Y')." 20:30 (WITA).");
                break;
            case 'personel':
                $this->reply('Berapa jumlah personel yang bertugas? Tulis angkanya saja.');
                break;
            case 'foto':
                $n = (int) ($d['photos'] ?? 0);
                $this->reply($n ? $n.' foto sudah diterima. Kirim foto lain atau ketik LANJUT.' : 'Kirim foto dokumentasi (maksimal '.config('whatsapp.max_photos').'), lalu ketik LANJUT.'.($optional ? ' Ketik LEWATI jika belum ada foto.' : ''));
                break;
            case 'lokasi':
                $this->send(['type' => 'interactive', 'interactive' => ['type' => 'location_request_message', 'body' => ['text' => 'Bagikan lokasi kegiatan. Lokasi hanya dipakai untuk laporan ini dan Anda tidak dilacak.'.($optional ? ' Ketik LEWATI jika tidak dapat mengirim lokasi.' : '')], 'action' => ['name' => 'send_location']]]);
                break;
            case 'konfirmasi':
                $summary = 'Periksa laporan Anda:'
                    ."\nJenis: ".$this->categories()[$d['category']]['name']
                    ."\nWaktu: ".CarbonImmutable::parse($d['at'])->format('d-m-Y H.i').' WITA'
                    ."\nPersonel: ".$d['people']
                    ."\nFoto: ".(int) ($d['photos'] ?? 0)
                    ."\nLokasi: ".(isset($d['lat']) ? sprintf('%.6F, %.6F', $d['lat'], $d['lon']) : 'tidak dikirim')
                    ."\nUraian: ".Str::limit($d['text'], 500);
                $this->send(['type' => 'interactive', 'interactive' => ['type' => 'button', 'body' => ['text' => $summary], 'action' => ['buttons' => [
                    ['type' => 'reply', 'reply' => ['id' => 'KIRIM', 'title' => 'Kirim']], ['type' => 'reply', 'reply' => ['id' => 'BATAL', 'title' => 'Batalkan']],
                ]]]]);
        }
    }

    private function status(int $member, string $no): void
    {
        $r = DB::table('silisda_records')->where('report_no', $no)->where('member_id', $member)->first(['verify_status', 'verify_note', 'handling_status']);
        $this->reply($r
            ? 'Laporan '.$no.': '.config('laporan.verify')[$r->verify_status].($r->handling_status ? ' · '.config('laporan.handling')[$r->handling_status] : '').($r->verify_note ? "\nCatatan: ".$r->verify_note : '')
            : 'Laporan '.$no.' tidak ditemukan pada nomor ini.');
    }

    private function help(): void
    {
        $this->reply("SI-LISDA Kabupaten Tanah Bumbu\nKetik LAPOR untuk membuat laporan.\nKetik STATUS diikuti nomor laporan untuk memeriksa laporan.\nKetik BATAL untuk menghapus draf.\nKeadaan darurat: hubungi 112.");
    }

    private function pick(string $text): ?string
    {
        $keys = array_keys($this->categories());
        if (ctype_digit($text)) {
            return $keys[(int) $text - 1] ?? null;
        }
        foreach ($this->categories() as $key => $c) {
            if (mb_strtolower($text) === mb_strtolower($c['name']) || mb_strtolower($text) === mb_strtolower(strtok($c['name'], ' '))) {
                return $key;
            }
        }

        return null;
    }

    private function time(string $text): ?CarbonImmutable
    {
        if (in_array($text, ['SEKARANG', 'TADI', 'BARU SAJA'], true)) {
            return CarbonImmutable::createFromTimestamp((int) $this->message->sent_ts, config('app.timezone'));
        }
        if (! preg_match('/^(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{4})\s+(\d{1,2})[:.](\d{2})$/', $text, $m) || ! checkdate((int) $m[2], (int) $m[1], (int) $m[3]) || $m[4] > 23 || $m[5] > 59) {
            return null;
        }
        $at = CarbonImmutable::create((int) $m[3], (int) $m[2], (int) $m[1], (int) $m[4], (int) $m[5], 0, config('app.timezone'));

        return $at->isAfter(now()->addMinutes(10)) || $at->isBefore(now()->subDays(30)) ? null : $at;
    }

    private function session(int $member): ?object
    {
        $s = DB::table('silisda_wa_sessions')->where('member_id', $member)->lockForUpdate()->first();
        if ($s && $s->expires_at < now()->toDateTimeString()) {
            $this->discard($s);

            return null;
        }

        return $s;
    }

    private function discard(object $session): void
    {
        $this->dropMedia($session->draft_uuid);
        DB::table('silisda_wa_sessions')->where('id', $session->id)->delete();
    }

    private function dropMedia(string $uuid): void
    {
        $q = DB::table('silisda_wa_media')->where('draft_uuid', $uuid)->whereNull('record_id');
        $paths = (clone $q)->whereNotNull('path')->pluck('path')->all();
        $q->update(['status' => 'gagal', 'path' => null, 'error' => 'Draf dibatalkan', 'updated_at' => now()]);
        DB::afterCommit(fn () => Storage::disk('local')->delete($paths));
    }

    private function save(object $session, array $draft): void
    {
        DB::table('silisda_wa_sessions')->where('id', $session->id)->update(['draft' => $this->seal($draft), 'state' => $this->next($draft), 'expires_at' => now()->addMinutes(config('whatsapp.session_minutes')), 'updated_at' => now()]);
    }

    private function draft(object $session): array
    {
        return json_decode(Crypt::decryptString($session->draft), true, 16, JSON_THROW_ON_ERROR);
    }

    private function seal(array $draft): string
    {
        return Crypt::encryptString(json_encode($draft, JSON_THROW_ON_ERROR));
    }

    private function categories(): array
    {
        return config('laporan.categories');
    }

    private static function text(string $body): array
    {
        return ['type' => 'text', 'text' => ['body' => $body]];
    }

    private function reply(string $body): void
    {
        $this->send(self::text($body));
    }

    private function send(array $message): void
    {
        $this->outbox->send($this->to, $message, 'balas:'.$this->message->message_hash.':'.$this->replies++);
    }
}

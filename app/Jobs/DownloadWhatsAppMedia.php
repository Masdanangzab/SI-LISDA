<?php

namespace App\Jobs;

use App\Services\ReportService;
use App\Support\UploadGuard;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class DownloadWhatsAppMedia implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public int $timeout = 90;

    public function __construct(public int $id) {}

    public function backoff(): array
    {
        return [10, 60, 300, 900];
    }

    public function handle(ReportService $reports): void
    {
        $row = DB::table('silisda_wa_media')->where('id', $this->id)->where('status', 'menunggu')->first();
        if (! $row) {
            return;
        }
        DB::table('silisda_wa_media')->where('id', $this->id)->increment('attempts');
        $path = $this->download($row->media_id);
        try {
            DB::transaction(function () use ($path, $reports) {
                $row = DB::table('silisda_wa_media')->where('id', $this->id)->lockForUpdate()->first();
                if ($row->status !== 'menunggu') {
                    Storage::disk('local')->delete($path);

                    return;
                }
                DB::table('silisda_wa_media')->where('id', $this->id)->update(['status' => 'tersimpan', 'path' => $path, 'error' => null, 'updated_at' => now()]);
                if ($row->record_id) {
                    // Laporan sudah dikonfirmasi saat foto masih diunduh; lampirkan sekarang.
                    $reports->addEvidence((int) $row->record_id, [self::file($path, $row)]);
                    DB::table('silisda_wa_media')->where('id', $this->id)->update(['status' => 'terlampir', 'path' => null]);
                    DB::afterCommit(fn () => Storage::disk('local')->delete($path));
                }
            });
        } catch (ValidationException) {
            Storage::disk('local')->delete($path);
            $this->mark('gagal', 'Foto ditolak: duplikat atau isi berkas tidak valid');
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }
    }

    public function failed(?\Throwable $e): void
    {
        $this->mark('gagal', $e instanceof \RuntimeException ? $e->getMessage() : 'Unduhan gagal');
    }

    public static function file(string $path, object $media): array
    {
        return ['path' => Storage::disk('local')->path($path), 'name' => 'foto-whatsapp-'.$media->id, 'meta' => ['member_id' => $media->member_id, 'source' => 'whatsapp', 'captured_at' => $media->created_at]];
    }

    private function download(string $mediaId): string
    {
        $base = rtrim(config('whatsapp.graph_url'), '/');
        $info = Http::withToken(config('whatsapp.access_token'))->connectTimeout(5)->timeout(20)->withoutRedirecting()
            ->get($base.'/'.config('whatsapp.graph_version').'/'.$mediaId);
        if (! $info->successful()) {
            throw new \RuntimeException('Info media HTTP '.$info->status());
        }
        $url = (string) $info->json('url');
        if (! self::trusted($url)) {
            throw new \RuntimeException('Alamat media tidak dipercaya');
        }
        if (! in_array($info->json('mime_type'), ['image/jpeg', 'image/png'], true) || (int) $info->json('file_size') > UploadGuard::MAX_FILE) {
            throw new \RuntimeException('Jenis atau ukuran foto tidak diizinkan');
        }
        $response = Http::withToken(config('whatsapp.access_token'))->connectTimeout(5)->timeout(60)->withoutRedirecting()
            ->withOptions(['progress' => function ($total, $done) {
                if ($done > UploadGuard::MAX_FILE) {
                    throw new \RuntimeException('Foto melebihi batas ukuran');
                }
            }])->get($url);
        $body = $response->body();
        if (! $response->successful() || $body === '') {
            throw new \RuntimeException('Unduhan foto HTTP '.$response->status());
        }
        $sha = $info->json('sha256');
        if (is_string($sha) && $sha !== '' && ! hash_equals(strtolower($sha), hash('sha256', $body))) {
            throw new \RuntimeException('Checksum foto tidak cocok');
        }
        $path = 'wa-staging/'.Str::uuid().'.bin';
        Storage::disk('local')->put($path, $body);
        if (! in_array(UploadGuard::extension(Storage::disk('local')->path($path)), ['jpg', 'png'], true)) {
            Storage::disk('local')->delete($path);
            throw new \RuntimeException('Isi foto tidak valid');
        }

        return $path;
    }

    /** Token hanya dikirim ke host media Meta, atau ke host Graph yang dikonfigurasi. */
    private static function trusted(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $graph = parse_url((string) config('whatsapp.graph_url'));
        if (app()->environment('local', 'testing') && $host === strtolower($graph['host'] ?? '')) {
            return true;
        }

        return parse_url($url, PHP_URL_SCHEME) === 'https' && ($host === 'lookaside.fbsbx.com' || str_ends_with($host, '.fbcdn.net') || $host === 'graph.facebook.com');
    }

    private function mark(string $status, string $error): void
    {
        DB::table('silisda_wa_media')->where('id', $this->id)->where('status', '<>', 'terlampir')->update(['status' => $status, 'path' => null, 'error' => mb_substr($error, 0, 200), 'updated_at' => now()]);
    }
}

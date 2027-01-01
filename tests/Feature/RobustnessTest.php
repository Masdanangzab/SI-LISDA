<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\BuildsSatlinmas;
use Tests\TestCase;

/** Masukan sembarang dari peran mana pun boleh ditolak, tetapi tidak boleh menimbulkan galat 500. */
class RobustnessTest extends TestCase
{
    use BuildsSatlinmas, RefreshDatabase;

    public function test_malformed_input_never_causes_a_server_error(): void
    {
        $this->region();
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $member = $this->member($this->a);
        $item = $this->report($this->user('desa', $this->a), $this->a);
        $keys = ['q', 'from', 'to', 'month', 'bulan', 'tahun', 'date', 'year', 'status', 'village', 'district', 'period', 'kind', 'page', 'stage', 'state', 'module', 'source', 'topic', 'user', 'resource', 'action', 'laporan', 'layers', 'record', 'record_id', 'village_id'];
        $sets = ['larik' => array_fill_keys($keys, ['x' => ['y']]), 'teks' => array_fill_keys($keys, "'\"><%00\u{FFFF}"), 'angka' => array_fill_keys($keys, '99999999999999999999'), 'negatif' => array_fill_keys($keys, '-1')];
        $users = ['admin' => $this->user('admin'), 'desa' => $this->user('desa', $this->a), 'posyandu' => $this->user('posyandu', $this->a), 'anggota' => $this->memberUser($member)];
        $bad = [];
        foreach ($users as $role => $u) {
            foreach (Route::getRoutes() as $route) {
                $uri = $route->uri();
                if (str_starts_with($uri, '_') || str_contains($uri, 'keluar') || str_contains($uri, 'logout')) {
                    continue;
                }
                foreach ([1, 'x', '99999999999999999999'] as $param) {
                    $path = preg_replace_callback('/\{(\w+)\??\}/', fn ($m) => match ($m[1]) { 'module' => 'kegiatan', 'format' => 'xlsx', default => (string) $param }, $uri);
                    $method = $route->methods()[0];
                    foreach ($sets as $name => $data) {
                        $u->refresh();
                        $r = $this->actingAs($u)->call($method, '/'.ltrim($path, '/'), $data);
                        if ($r->getStatusCode() >= 500 && $r->getStatusCode() !== 503) {
                            $bad["$method $uri ".$r->exception?->getFile().$r->exception?->getLine()] ??= "$role $method $path [$name]: ".substr((string) $r->exception?->getMessage(), 0, 160).' @'.basename((string) $r->exception?->getFile()).':'.$r->exception?->getLine();
                        }
                    }
                    if (! str_contains($uri, '{')) {
                        break;
                    }
                }
            }
        }
        $this->assertSame([], array_values($bad));
    }
}

<?php
namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Synthetic HTTP regression; no database or real operator data. */
class NetworkTrustTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Route::get('/__test/network-trust', function (Request $request) {
            return response()->json([
                'ip' => $request->ip(),
                'url' => route('card.verify', '00000000-0000-4000-8000-000000000001'),
            ]);
        });
    }

    public function test_direct_connection_ignores_forwarded_headers(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10', 'HTTP_HOST' => 'localhost'])
            ->get('/__test/network-trust', [
                'X-Forwarded-For' => '198.51.100.20',
                'X-Forwarded-Host' => 'untrusted.example',
                'X-Forwarded-Proto' => 'https',
                'X-Forwarded-Prefix' => '/unexpected',
                'Forwarded' => 'for=198.51.100.20;host=untrusted.example;proto=https',
            ])->assertOk()->assertExactJson([
                'ip' => '192.0.2.10',
                'url' => 'http://localhost/kta/verifikasi/00000000-0000-4000-8000-000000000001',
            ]);
    }

    public function test_unapproved_host_is_rejected(): void
    {
        $this->withServerVariables(['HTTP_HOST' => 'untrusted.example'])
            ->get('http://untrusted.example/__test/network-trust')->assertStatus(400);
    }
}

<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class CanonicalHost
{
    public function handle(Request $request, Closure $next): Response
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST);
        if (!is_string($host) || $host === '') {
            abort(503, 'Konfigurasi alamat aplikasi belum valid.');
        }
        // Di komputer pengembang, localhost dan 127.0.0.1 adalah tempat yang sama (`artisan serve` memakai yang kedua).
        $loopback = ['localhost', '127.0.0.1'];
        $sameMachine = app()->environment('local') && in_array($host, $loopback, true) && in_array($request->getHost(), $loopback, true);
        if (!$sameMachine && strcasecmp($request->getHost(), $host) !== 0) {
            abort(400, 'Alamat host tidak diizinkan.');
        }
        return $next($request);
    }
}

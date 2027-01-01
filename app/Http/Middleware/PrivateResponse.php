<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;

class PrivateResponse
{
    public function handle(Request $request, Closure $next)
    {
        $nonce = Str::random(24);
        View::share('cspNonce', $nonce);
        $response = $next($request);
        $google = $request->routeIs('gis.layer') && config('silisda.maps_key') ? ' https://maps.googleapis.com https://maps.gstatic.com' : '';
        $img = ["'self'", 'data:', 'blob:'];
        foreach ([config('laporan.map_tiles'), config('laporan.satellite_tiles')] as $url) {
            if ($host = parse_url(str_replace('{s}.', '*.', (string) $url), PHP_URL_HOST)) {
                $img[] = 'https://'.$host;
            }
        }
        $response->headers->set('Content-Security-Policy', implode('; ', [
            "default-src 'self'", "script-src 'self' 'nonce-$nonce'$google", "style-src 'self' 'unsafe-inline'".($google ? ' https://fonts.googleapis.com' : ''),
            'img-src '.implode(' ', $img).($google ? ' https://*.googleapis.com https://*.gstatic.com https://*.google.com https://*.googleusercontent.com' : ''),
            "font-src 'self'".($google ? ' https://fonts.gstatic.com' : ''), "connect-src 'self'".($google ? ' https://*.googleapis.com' : ''), "object-src 'none'", "base-uri 'self'", "form-action 'self'", "frame-ancestors 'none'",
        ]));
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Permissions-Policy', 'camera=(self), geolocation=(self), microphone=()');
        // Penyedia peta memerlukan asal situs; jalur dan isi alamat tidak pernah ikut terkirim.
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Kata sandi awal wajib diganti; verifikasi dua langkah wajib untuk peran yang ditentukan konfigurasi. */
class AccountReady
{
    public function handle(Request $request, Closure $next)
    {
        $u = $request->user();
        if ($u && ! $request->routeIs('account', 'account.*', 'logout')) {
            $message = match (true) {
                (bool) $u->must_change_password => 'Ganti kata sandi awal sebelum melanjutkan.',
                in_array($u->role, config('silisda.mfa_roles'), true) && ! $u->totp_enabled_at => 'Aktifkan verifikasi dua langkah sebelum melanjutkan.',
                default => null,
            };
            if ($message) {
                return $request->expectsJson() ? response()->json(['message' => $message], 403) : redirect()->route('account')->withErrors(['akun' => $message]);
            }
        }

        return $next($request);
    }
}

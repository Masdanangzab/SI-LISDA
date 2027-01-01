<?php
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', api: __DIR__.'/../routes/api.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware): void { // Default direct connection: never trust forwarded headers.
        // Isi TRUSTED_PROXIES hanya dengan alamat reverse proxy milik sendiri.
        $middleware->trustProxies(at: array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', ''))))), headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);
        $middleware->append(\App\Http\Middleware\CanonicalHost::class);
        $middleware->appendToGroup('web',\App\Http\Middleware\PrivateResponse::class);
        $middleware->appendToGroup('web',\App\Http\Middleware\AccountReady::class);
        $middleware->appendToGroup('web',\App\Http\Middleware\PilihanPeriode::class);
        $middleware->alias(['abilities'=>\Laravel\Sanctum\Http\Middleware\CheckAbilities::class]); })
    ->withExceptions(function (Exceptions $exceptions): void { $exceptions->dontFlash(['current_password','password','password_confirmation','nik','address','phone','description','token','summary','contact','reporter','code','text']); })
    ->create();

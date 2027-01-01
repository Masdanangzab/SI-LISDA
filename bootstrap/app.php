<?php
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware): void { // Default direct connection: never trust forwarded headers.
        $middleware->trustProxies(at: [], headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);
        $middleware->append(\App\Http\Middleware\CanonicalHost::class);
        $middleware->appendToGroup('web',\App\Http\Middleware\PrivateResponse::class); })
    ->withExceptions(function (Exceptions $exceptions): void { $exceptions->dontFlash(['current_password','password','password_confirmation','nik','address','phone','description','token','summary']); })
    ->create();

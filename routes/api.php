<?php

use App\Http\Controllers\Api\V1Controller as V1;
use App\Http\Controllers\WhatsAppController;
use Illuminate\Support\Facades\Route;

// Webhook Meta: tanpa sesi dan CSRF, diamankan dengan HMAC atas isi mentah.
Route::middleware('throttle:whatsapp')->group(function () {
    Route::get('/whatsapp/webhook', [WhatsAppController::class, 'challenge']);
    Route::post('/whatsapp/webhook', [WhatsAppController::class, 'receive'])->name('whatsapp.webhook');
});

Route::prefix('v1')->group(function () {
    Route::post('/masuk', [V1::class, 'login'])->middleware('throttle:login');
    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
        Route::middleware('can:use-silisda')->group(function () {
            Route::get('/wilayah', [V1::class, 'regions'])->middleware('abilities:wilayah:baca');
            Route::get('/statistik', [V1::class, 'statistics'])->middleware('abilities:statistik:baca');
            Route::get('/laporan', [V1::class, 'reports'])->middleware('abilities:laporan:baca');
        });
        Route::middleware(['can:member-portal', 'abilities:laporan:kirim'])->group(function () {
            Route::post('/laporan', [V1::class, 'submit'])->middleware('throttle:20,1,api-laporan');
            Route::get('/laporan-saya', [V1::class, 'myReports']);
        });
    });
});

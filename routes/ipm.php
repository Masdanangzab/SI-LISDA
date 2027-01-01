<?php

use App\Http\Controllers\IpmController as Ipm;
use Illuminate\Support\Facades\Route;

// Dimuat dari routes/web.php. Setiap tahun punya laporan, instrumen, dan bukti sendiri.
Route::prefix('ipm')->name('silisda.ipm.')->middleware(['auth', 'can:view-ipm'])->group(function () {
    Route::get('/', [Ipm::class, 'home'])->name('home');
    Route::post('/buka-tahun', [Ipm::class, 'open'])->middleware('can:edit-ipm')->name('open');
    Route::prefix('{year}')->where(['year' => '20[0-9]{2}'])->group(function () {
        Route::get('/', [Ipm::class, 'index'])->name('index');
        Route::get('/export', [Ipm::class, 'export'])->name('export');
        Route::get('/evidence/{id}', [Ipm::class, 'download'])->whereNumber('id')->name('download');
        Route::middleware('can:edit-ipm')->group(function () {
            Route::get('/instrumen', [Ipm::class, 'instrumentForm'])->name('instrument');
            Route::post('/instrumen', [Ipm::class, 'instrumentSave'])->name('instrument.save');
            Route::post('/answer/{code}', [Ipm::class, 'save'])->name('save');
            Route::post('/scale', [Ipm::class, 'scale'])->name('scale');
            Route::post('/evidence/{code}', [Ipm::class, 'upload'])->name('upload');
            Route::post('/evidence/{code}/{id}/replace', [Ipm::class, 'replace'])->whereNumber('id')->name('replace');
            Route::post('/center/{code}', [Ipm::class, 'attachCenter'])->name('center');
            Route::post('/submit', [Ipm::class, 'submit'])->name('submit');
        });
        Route::post('/review', [Ipm::class, 'review'])->middleware('can:verify-ipm')->name('review');
    });
});

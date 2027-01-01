<?php
use App\Http\Controllers\Ipm2026Controller as Ipm;
use Illuminate\Support\Facades\Route;

// Include from routes/web.php, so session authentication and CSRF protection apply.
Route::prefix('ipm/2026')->name('silisda.ipm.')->middleware(['auth','can:view-ipm'])->group(function () {
    Route::get('/',[Ipm::class,'index'])->name('index');
    Route::get('/export',[Ipm::class,'export'])->name('export');
    Route::get('/evidence/{id}',[Ipm::class,'download'])->whereNumber('id')->name('download');
    Route::middleware('can:edit-ipm')->group(function () {
        Route::post('/answer/{code}',[Ipm::class,'save'])->name('save');
        Route::post('/evidence/{code}',[Ipm::class,'upload'])->name('upload');
        Route::post('/evidence/{code}/{id}/replace',[Ipm::class,'replace'])->whereNumber('id')->name('replace');
        Route::post('/center/{code}',[Ipm::class,'attachCenter'])->name('center');
        Route::post('/scale',[Ipm::class,'scale'])->name('scale');
        Route::post('/submit',[Ipm::class,'submit'])->name('submit');
    });
    Route::post('/review',[Ipm::class,'review'])->middleware('can:verify-ipm')->name('review');
});

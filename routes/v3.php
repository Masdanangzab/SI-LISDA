<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\V3Controller as V;
Route::middleware(['auth','can:use-silisda'])->prefix('v3')->name('v3.')->group(function(){
 Route::get('/iks',[V::class,'iks'])->name('iks');Route::post('/iks',[V::class,'iksSubmit'])->middleware('can:edit-silisda')->name('iks.submit');Route::post('/iks/{id}/review',[V::class,'iksReview'])->where(['id' => '[0-9]{1,18}'])->middleware('can:verify-ipm')->name('iks.review');
 Route::get('/alerts',[V::class,'alerts'])->name('alerts');Route::get('/teams',[V::class,'teams'])->name('teams');Route::post('/teams',[V::class,'teamSave'])->middleware('can:edit-silisda')->name('teams.save');
 Route::get('/ai',[V::class,'ai'])->middleware('can:manage-silisda')->name('ai');Route::post('/ai',[V::class,'aiRun'])->middleware(['can:manage-silisda','throttle:3,1,v3-ai'])->name('ai.run');
});

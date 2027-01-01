<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UltimateController as U;
use App\Http\Controllers\PublicServiceController as P;
Route::get('/ultimate/evidence/{id}',[U::class,'download'])->where(['id' => '[0-9]{1,18}'])->middleware(['auth','can:use-posyandu'])->name('ultimate.download');
Route::middleware(['auth','can:use-silisda'])->prefix('ultimate')->name('ultimate.')->group(function(){
 Route::get('/iks',[U::class,'iks'])->name('iks');Route::get('/poskamling/{id}',[U::class,'postIdentity'])->where(['id' => '[0-9]{1,18}'])->name('post');Route::get('/command',[U::class,'command'])->name('command');Route::get('/evidence',[U::class,'documents'])->name('documents');Route::get('/ipm-candidates',[U::class,'candidates'])->name('candidates');Route::get('/assignments',[U::class,'assignments'])->name('assignments');Route::get('/assignments/{id}',[U::class,'assignment'])->where(['id' => '[0-9]{1,18}'])->name('assignment');Route::get('/assistant',[U::class,'assistant'])->name('assistant');
 Route::middleware('can:edit-silisda')->group(function(){Route::post('/evidence',[U::class,'documentSave'])->name('document.save');Route::post('/assignments',[U::class,'assignmentSave'])->name('assignment.save');Route::post('/assignments/{id}/remove/{member}',[U::class,'removePlanned'])->where(['id' => '[0-9]{1,18}', 'member' => '[0-9]{1,18}'])->name('remove');Route::post('/assignments/{id}/team',[U::class,'assignTeam'])->where(['id' => '[0-9]{1,18}'])->name('team');Route::post('/assignments/{id}/attendance',[U::class,'attendance'])->where(['id' => '[0-9]{1,18}'])->name('attendance');});
 Route::post('/evidence/{id}/review',[U::class,'review'])->where(['id' => '[0-9]{1,18}'])->middleware('can:verify-ipm')->name('review');
 Route::post('/assignments/{id}/status',[U::class,'transition'])->where(['id' => '[0-9]{1,18}'])->middleware('can:issue-assignments')->name('transition');
 Route::middleware('can:manage-silisda')->group(function(){Route::post('/evidence/{id}/purge',[U::class,'purge'])->where(['id' => '[0-9]{1,18}'])->name('purge');Route::post('/innovation',[U::class,'measure'])->name('measure');Route::get('/public-queue',[P::class,'queue'])->name('queue');Route::post('/public-queue/{id}',[P::class,'review'])->where(['id' => '[0-9]{1,18}'])->name('moderate');});
 Route::get('/innovation',[U::class,'innovation'])->middleware('can:view-ipm')->name('innovation');
});
Route::get('/layanan-masyarakat',[P::class,'index'])->name('public.intake');Route::post('/layanan-masyarakat',[P::class,'submit'])->middleware('throttle:3,10,ultimate-layanan-masyarakat')->name('public.submit');Route::post('/layanan-masyarakat/status',[P::class,'track'])->middleware('throttle:10,1,ultimate-layanan-masyarakat-status')->name('public.track');

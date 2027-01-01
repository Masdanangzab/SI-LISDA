<?php
use App\Http\Controllers\SessionController as Session;
use App\Http\Controllers\SilisdaController as S;
use Illuminate\Support\Facades\Route;
Route::get('/login',fn()=>view('silisda.login'))->middleware('guest')->name('login');
Route::post('/login',[Session::class,'login'])->middleware(['guest','throttle:5,1']);
Route::post('/logout',[Session::class,'logout'])->middleware('auth')->name('logout');
Route::get('/kta/verifikasi/{token}',[S::class,'verify'])->whereUuid('token')->middleware('throttle:30,1')->name('card.verify');
Route::middleware(['auth','can:use-silisda'])->group(function(){
 Route::get('/anggota/ekspor-xlsx',[S::class,'memberXlsx'])->middleware('throttle:5,1')->name('members.xlsx');
 Route::get('/kegiatan/{id}/pdf',[S::class,'activityPdf'])->whereNumber('id')->middleware('throttle:10,1')->name('activity.pdf');
 Route::get('/',[S::class,'home'])->name('home'); Route::get('/kualitas-data',[S::class,'quality'])->name('quality'); Route::get('/anggota',[S::class,'memberList'])->name('members');Route::get('/anggota/{id}/kta',[S::class,'card'])->whereNumber('id')->name('card');
 Route::get('/modul/{module}',[S::class,'recordList'])->name('records');Route::get('/modul/{module}/ekspor',[S::class,'export'])->name('records.export');Route::get('/gis',[S::class,'gis'])->name('gis');Route::get('/gis/{layer}',[S::class,'mapLayer'])->whereIn('layer',['gangguan','keaktifan','poskamling'])->name('gis.layer');Route::get('/112',[S::class,'callCenter'])->name('call112');Route::get('/gis/geojson',[S::class,'geojson'])->name('gis.export');
 Route::middleware('can:edit-silisda')->group(function(){Route::get('/anggota/tambah',[S::class,'memberForm'])->name('members.new');Route::get('/anggota/{id}/edit',[S::class,'memberForm'])->whereNumber('id')->name('members.edit');Route::post('/anggota/simpan/{id?}',[S::class,'memberSave'])->whereNumber('id')->name('members.save');Route::get('/modul/{module}/tambah',[S::class,'recordForm'])->name('records.new');Route::get('/modul/{module}/{id}/edit',[S::class,'recordForm'])->whereNumber('id')->name('records.edit');Route::post('/modul/{module}/simpan/{id?}',[S::class,'recordSave'])->whereNumber('id')->name('records.save');Route::post('/modul/{module}/{id}/arsip',[S::class,'archive'])->whereNumber('id')->name('records.archive');});
 Route::middleware('can:manage-silisda')->group(function(){Route::get('/admin',[S::class,'admin'])->name('admin');Route::get('/admin/wilayah/{id}/edit',[S::class,'villageEdit'])->whereNumber('id')->name('admin.village.edit');Route::post('/admin/wilayah/{id}/edit',[S::class,'villageUpdate'])->whereNumber('id')->name('admin.village.update');Route::post('/admin/akun',[S::class,'account'])->name('admin.user');Route::post('/admin/akun/{id}/status',[S::class,'toggle'])->whereNumber('id')->name('admin.toggle');});
});
require __DIR__.'/ipm2026.php';

require __DIR__.'/ultimate.php';

require __DIR__.'/v3.php';

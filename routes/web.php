<?php

use App\Http\Controllers\EvaluationController as Evaluation;
use App\Http\Controllers\CardController as Card;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\DashboardController as Dash;
use App\Http\Controllers\EducationController as Edu;
use App\Http\Controllers\LaunchController as Launch;
use App\Http\Controllers\MapController as Map;
use App\Http\Controllers\MemberController as Member;
use App\Http\Controllers\OpsController as Ops;
use App\Http\Controllers\PortalController as Portal;
use App\Http\Controllers\PosyanduController as Posyandu;
use App\Http\Controllers\ProfileRequestController as Profile;
use App\Http\Controllers\RecapController as Recap;
use App\Http\Controllers\ReportController as Report;
use App\Http\Controllers\SessionController as Session;
use App\Http\Controllers\SilisdaController as S;
use App\Http\Controllers\SystemController as Sys;
use App\Http\Controllers\TrantibController as Trantib;
use App\Http\Controllers\WhatsAppController as Wa;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', fn () => view('silisda.login'))->name('login');
    Route::post('/login', [Session::class, 'login'])->middleware('throttle:login');
    Route::get('/login/verifikasi', [Session::class, 'mfa'])->name('mfa');
    Route::post('/login/verifikasi', [Session::class, 'mfaCheck'])->middleware('throttle:5,1,web-login-verifikasi')->name('mfa.check');
});
// Halaman depan: tamu melihat layanan publik, petugas langsung ke dashboard.
Route::get('/', [Dash::class, 'front'])->name('home');
Route::get('/edukasi', [Edu::class, 'index'])->name('education');
Route::get('/edukasi/{slug}', [Edu::class, 'read'])->where('slug', '[a-z0-9-]+')->name('education.read');
Route::get('/kta/verifikasi/{token}', [S::class, 'verify'])->whereUuid('token')->middleware('throttle:30,1,web-kta-verifikasi')->name('card.verify');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [Session::class, 'logout'])->name('logout');
    Route::get('/akun', [Session::class, 'account'])->name('account');
    Route::post('/akun/kata-sandi', [Session::class, 'password'])->middleware('throttle:5,1,web-akun-kata-sandi')->name('account.password');
    Route::post('/akun/verifikasi-dua-langkah', [Session::class, 'mfaEnable'])->middleware('throttle:5,1,web-akun-verifikasi-dua-langkah')->name('account.mfa');
    Route::get('/survei', [Evaluation::class, 'survey'])->name('survey');
    Route::post('/survei', [Evaluation::class, 'surveySave'])->middleware('throttle:10,1,web-survei')->name('survey.save');
    Route::get('/menu', [MenuController::class, 'all'])->name('menu');
    Route::get('/notifikasi', [Sys::class, 'notifications'])->name('notifications');
    Route::get('/notifikasi/{id}', [Sys::class, 'openNotification'])->where(['id' => '[0-9]{1,18}'])->name('notifications.open');
    Route::post('/notifikasi/dibaca', [Sys::class, 'readAll'])->name('notifications.read');
    Route::get('/anggota/{id}/foto', [Member::class, 'photo'])->where(['id' => '[0-9]{1,18}'])->name('members.photo');
});

// Portal anggota: hanya data milik anggota yang sedang masuk.
Route::middleware(['auth', 'can:member-portal'])->prefix('portal')->name('portal.')->group(function () {
    Route::get('/', [Portal::class, 'home'])->name('home');
    Route::get('/lapor', [Portal::class, 'form'])->name('form');
    Route::post('/lapor', [Portal::class, 'store'])->middleware('throttle:30,1,web-lapor')->name('store');
    Route::get('/data-saya', [Profile::class, 'form'])->name('profile');
    Route::post('/data-saya', [Profile::class, 'store'])->middleware('throttle:10,1,web-data-saya')->name('profile.save');
    Route::get('/csrf', fn () => response()->json(['token' => csrf_token(), 'user' => auth()->id()]))->name('csrf');
    Route::get('/laporan/{id}', [Portal::class, 'report'])->where(['id' => '[0-9]{1,18}'])->name('report');
    Route::get('/kta', [Portal::class, 'card'])->middleware('throttle:10,1,web-kta')->name('card');
    Route::post('/penugasan/{assignment}/hadir', [Portal::class, 'checkin'])->where(['assignment' => '[0-9]{1,18}'])->name('checkin');
});

// Laporan, register modul, dan menu Posyandu 6 SPM; akun Posyandu hanya menjangkau modul Posyandu.
Route::middleware(['auth', 'can:use-posyandu'])->group(function () {
    Route::get('/laporan/{id}', [Report::class, 'show'])->where(['id' => '[0-9]{1,18}'])->name('reports.show');
    Route::get('/laporan/{id}/pdf', [Report::class, 'pdf'])->where(['id' => '[0-9]{1,18}'])->middleware('throttle:20,1,web-laporan-pdf')->name('reports.pdf');
    Route::get('/modul/{module}', [S::class, 'recordList'])->name('records');
    Route::get('/modul/{module}/ekspor', [S::class, 'export'])->name('records.export');
    Route::middleware('can:edit-records')->group(function () {
        Route::get('/buat-laporan', [MenuController::class, 'start'])->name('report.start');
        Route::get('/modul/{module}/tambah', [S::class, 'recordForm'])->name('records.new');
        Route::get('/modul/{module}/{id}/edit', [S::class, 'recordForm'])->where(['id' => '[0-9]{1,18}'])->name('records.edit');
        Route::post('/modul/{module}/simpan/{id?}', [S::class, 'recordSave'])->where(['id' => '[0-9]{1,18}'])->name('records.save');
        Route::post('/modul/{module}/{id}/arsip', [S::class, 'archive'])->where(['id' => '[0-9]{1,18}'])->name('records.archive');
        Route::post('/posyandu/simpan/{id?}', [Ops::class, 'posyanduSave'])->where(['id' => '[0-9]{1,18}'])->name('ops.posyandu.save');
    });
    Route::get('/posyandu', [Ops::class, 'posyandu'])->name('ops.posyandu');
    Route::get('/posyandu/kader', [Posyandu::class, 'cadres'])->middleware('can:view-cadres')->name('cadres');
    Route::post('/posyandu/kader/simpan/{id?}', [Posyandu::class, 'cadreSave'])->where(['id' => '[0-9]{1,18}'])->middleware('can:edit-cadres')->name('cadres.save');
    Route::middleware('can:edit-cadres')->group(function () {
        Route::get('/posyandu/kader/impor', [Posyandu::class, 'importForm'])->name('cadres.import');
        Route::get('/posyandu/kader/impor/templat', [Posyandu::class, 'importTemplate'])->name('cadres.template');
        Route::post('/posyandu/kader/impor', [Posyandu::class, 'import'])->middleware('throttle:10,1,web-kader-impor')->name('cadres.import.run');
    });
    Route::get('/posyandu/rekap', [Posyandu::class, 'recap'])->name('posyandu.recap');
    Route::get('/posyandu/rekap/{format}', [Posyandu::class, 'export'])->whereIn('format', ['pdf', 'xlsx'])->middleware('throttle:20,1,web-posyandu-rekap')->name('posyandu.recap.export');
});

Route::middleware(['auth', 'can:use-silisda'])->group(function () {
    Route::get('/ruang-kendali', [Dash::class, 'screen'])->name('screen');
    Route::get('/ruang-kendali/data', [Dash::class, 'feed'])->middleware('throttle:60,1,web-ruang-kendali-data')->name('screen.feed');
    Route::get('/kualitas-data', [S::class, 'quality'])->name('quality');

    // Laporan semua kanal
    Route::get('/laporan', [Report::class, 'index'])->name('reports.index');
    Route::post('/laporan/{id}/verifikasi', [Report::class, 'verify'])->where(['id' => '[0-9]{1,18}'])->middleware('can:verify-reports')->name('reports.verify');
    Route::post('/laporan/{id}/pelapor', [Report::class, 'reporter'])->where(['id' => '[0-9]{1,18}'])->name('reports.reporter');
    Route::middleware('can:edit-silisda')->group(function () {
        Route::post('/laporan/{id}/tindak-lanjut', [Report::class, 'followUp'])->where(['id' => '[0-9]{1,18}'])->name('reports.followup');
        Route::post('/laporan/{id}/peserta', [Report::class, 'participant'])->where(['id' => '[0-9]{1,18}'])->name('reports.participant');
        Route::post('/laporan/{id}/peserta/{participant}/hapus', [Report::class, 'removeParticipant'])->where(['id' => '[0-9]{1,18}', 'participant' => '[0-9]{1,18}'])->name('reports.participant.remove');
        Route::post('/laporan/{id}/peserta/{participant}/sertifikat', [Report::class, 'certificate'])->where(['id' => '[0-9]{1,18}', 'participant' => '[0-9]{1,18}'])->name('reports.certificate');
        Route::post('/laporan/{id}/peserta/{participant}/nilai', [Evaluation::class, 'trainingScore'])->where(['id' => '[0-9]{1,18}', 'participant' => '[0-9]{1,18}'])->name('reports.score');
        Route::post('/laporan/{id}/barang', [Report::class, 'assetMove'])->where(['id' => '[0-9]{1,18}'])->name('reports.asset');
    });
    Route::get('/rekap', [Recap::class, 'index'])->name('recap');
    Route::get('/rekap/unduh/{format}', [Recap::class, 'export'])->whereIn('format', ['pdf', 'xlsx'])->middleware('throttle:10,1,web-rekap-unduh')->name('recap.export');

    // Anggota dan KTA
    Route::middleware('can:view-members')->group(function () {
        Route::get('/anggota', [S::class, 'memberList'])->name('members');
        Route::get('/anggota/ekspor-xlsx', [S::class, 'memberXlsx'])->middleware('throttle:5,1,web-anggota-ekspor-xlsx')->name('members.xlsx');
        Route::get('/anggota/{id}', [Member::class, 'show'])->where(['id' => '[0-9]{1,18}'])->name('members.show');
        Route::get('/anggota/{id}/kta', [S::class, 'card'])->where(['id' => '[0-9]{1,18}'])->name('card');
        Route::get('/kta', [Card::class, 'index'])->name('cards');
    });
    Route::middleware('can:edit-members')->group(function () {
        Route::get('/anggota/usulan', [Profile::class, 'index'])->name('members.requests');
        Route::post('/anggota/usulan/{id}', [Profile::class, 'decide'])->where(['id' => '[0-9]{1,18}'])->name('members.requests.decide');
        Route::get('/anggota/tambah', [S::class, 'memberForm'])->name('members.new');
        Route::get('/anggota/{id}/edit', [S::class, 'memberForm'])->where(['id' => '[0-9]{1,18}'])->name('members.edit');
        Route::post('/anggota/simpan/{id?}', [S::class, 'memberSave'])->where(['id' => '[0-9]{1,18}'])->name('members.save');
        Route::post('/anggota/{id}/riwayat', [Member::class, 'event'])->where(['id' => '[0-9]{1,18}'])->name('members.event');
        Route::post('/anggota/{id}/akun', [Member::class, 'account'])->where(['id' => '[0-9]{1,18}'])->name('members.account');
        Route::get('/anggota/impor', [Member::class, 'importForm'])->name('members.import');
        Route::get('/anggota/impor/templat', [Member::class, 'importTemplate'])->name('members.template');
        Route::post('/anggota/{id}/nik', [Member::class, 'revealNik'])->where(['id' => '[0-9]{1,18}'])->middleware('can:manage-silisda')->name('members.nik');
        Route::post('/anggota/impor', [Member::class, 'import'])->middleware('throttle:10,1,web-anggota-impor')->name('members.import.run');
    });
    Route::middleware('can:issue-cards')->group(function () {
        Route::post('/kta/terbitkan', [Card::class, 'issue'])->name('cards.issue');
        Route::post('/kta/{id}/cabut', [Card::class, 'revoke'])->where(['id' => '[0-9]{1,18}'])->name('cards.revoke');
        Route::post('/kta/pdf', [Card::class, 'pdf'])->middleware('throttle:20,1,web-kta-pdf')->name('cards.pdf');
    });

    // Penertiban Perda dan capaian layanan Trantibum
    Route::get('/penertiban', [Trantib::class, 'index'])->name('cases');
    Route::get('/penertiban/{id}', [Trantib::class, 'show'])->where(['id' => '[0-9]{1,18}'])->name('cases.show');
    Route::get('/capaian-layanan', [Trantib::class, 'service'])->name('service');
    Route::middleware('can:edit-cases')->group(function () {
        Route::get('/penertiban/tambah', [Trantib::class, 'form'])->name('cases.new');
        Route::post('/penertiban', [Trantib::class, 'store'])->name('cases.store');
    });
    Route::middleware('can:handle-cases')->group(function () {
        Route::post('/penertiban/{id}/tahap', [Trantib::class, 'advance'])->where(['id' => '[0-9]{1,18}'])->name('cases.advance');
        Route::post('/penertiban/{id}/selesai', [Trantib::class, 'close'])->where(['id' => '[0-9]{1,18}'])->name('cases.close');
        Route::get('/penertiban/{id}/surat/{step}', [Trantib::class, 'letter'])->where(['id' => '[0-9]{1,18}', 'step' => '[0-9]{1,18}'])->middleware('throttle:20,1,web-penertiban-surat')->name('cases.letter');
    });
    Route::middleware('can:manage-education')->prefix('materi-edukasi')->group(function () {
        Route::get('/', [Edu::class, 'manage'])->name('articles');
        Route::get('/tambah', [Edu::class, 'form'])->name('articles.new');
        Route::get('/{id}/edit', [Edu::class, 'form'])->where(['id' => '[0-9]{1,18}'])->name('articles.edit');
        Route::post('/simpan/{id?}', [Edu::class, 'save'])->where(['id' => '[0-9]{1,18}'])->name('articles.save');
    });

    // Register modul
    Route::get('/kegiatan/{id}/pdf', [S::class, 'activityPdf'])->where(['id' => '[0-9]{1,18}'])->middleware('throttle:10,1,web-kegiatan-pdf')->name('activity.pdf');
    Route::get('/112', [S::class, 'callCenter'])->name('call112');

    // Peta
    Route::get('/gis', [Map::class, 'index'])->name('gis');
    Route::get('/gis/data', [Map::class, 'data'])->middleware('throttle:60,1,web-gis-data')->name('gis.data');
    Route::get('/gis/batas', [Map::class, 'boundaries'])->name('gis.boundaries');
    Route::get('/gis/persebaran', [S::class, 'gis'])->name('gis.distribution');
    Route::get('/gis/geojson', [S::class, 'geojson'])->name('gis.export');
    Route::get('/gis/{layer}', [S::class, 'mapLayer'])->whereIn('layer', ['gangguan', 'keaktifan', 'poskamling'])->name('gis.layer');

    // Organisasi, jadwal, posyandu, pemerataan pelatihan
    Route::get('/jadwal', [Ops::class, 'schedules'])->name('ops.schedules');
    Route::get('/organisasi', [Ops::class, 'organization'])->name('ops.organization');
    Route::get('/persediaan-sarana', [Evaluation::class, 'stock'])->name('ops.stock');
    Route::get('/pemerataan-pelatihan', [Ops::class, 'training'])->name('ops.training');
    Route::get('/penugasan/{id}/pdf', [Ops::class, 'assignmentLetter'])->where(['id' => '[0-9]{1,18}'])->middleware('throttle:20,1,web-penugasan-pdf')->name('ops.assignment.pdf');
    Route::middleware('can:edit-silisda')->group(function () {
        Route::post('/jadwal', [Ops::class, 'scheduleSave'])->name('ops.schedules.save');
        Route::post('/jadwal/{id}/hapus', [Ops::class, 'scheduleDelete'])->where(['id' => '[0-9]{1,18}'])->name('ops.schedules.delete');
    });
    Route::middleware('can:edit-members')->group(function () {
        Route::post('/organisasi/jabatan', [Ops::class, 'positionSave'])->name('ops.position.save');
        Route::post('/organisasi/jabatan/{id}/akhiri', [Ops::class, 'positionEnd'])->where(['id' => '[0-9]{1,18}'])->name('ops.position.end');
    });
    Route::get('/survei/hasil', [Evaluation::class, 'surveyResult'])->middleware('can:view-ipm')->name('survey.result');
    Route::get('/kinerja', [Sys::class, 'performance'])->middleware('can:view-ipm')->name('performance');

    Route::get('/indeks/bobot', [Sys::class, 'indexConfig'])->middleware('can:view-ipm')->name('index.config');
    Route::post('/indeks/bobot', [Sys::class, 'indexSave'])->middleware('can:edit-ipm')->name('index.save');
    Route::post('/indeks/bobot/{id}/setujui', [Sys::class, 'indexApprove'])->where(['id' => '[0-9]{1,18}'])->middleware('can:approve-index')->name('index.approve');

    Route::get('/admin/audit', [Sys::class, 'audit'])->middleware('can:view-audit')->name('audit');
    Route::middleware('can:manage-silisda')->group(function () {
        Route::get('/admin', [S::class, 'admin'])->name('admin');
        Route::get('/admin/wilayah/{id}/edit', [S::class, 'villageEdit'])->where(['id' => '[0-9]{1,18}'])->name('admin.village.edit');
        Route::post('/admin/wilayah/{id}/edit', [S::class, 'villageUpdate'])->where(['id' => '[0-9]{1,18}'])->name('admin.village.update');
        Route::post('/admin/wilayah/{id}/status', [Sys::class, 'villageToggle'])->where(['id' => '[0-9]{1,18}'])->name('admin.village.toggle');
        Route::get('/admin/kesiapan', [Launch::class, 'readiness'])->name('launch');
        Route::get('/admin/akun-wilayah', [Launch::class, 'accounts'])->name('admin.bulk');
        Route::post('/admin/akun-wilayah', [Launch::class, 'createAccounts'])->middleware('throttle:10,1,web-akun-wilayah')->name('admin.bulk.create');
        Route::post('/admin/akun', [S::class, 'account'])->name('admin.user');
        Route::post('/admin/akun/{id}/status', [S::class, 'toggle'])->where(['id' => '[0-9]{1,18}'])->name('admin.toggle');
        Route::post('/admin/akun/{id}/atur-ulang', [S::class, 'resetAccess'])->where(['id' => '[0-9]{1,18}'])->name('admin.reset');
        Route::post('/kinerja/sasaran', [Sys::class, 'targetSave'])->name('performance.target');
        Route::get('/admin/token', [Sys::class, 'tokens'])->name('tokens');
        Route::post('/admin/token', [Sys::class, 'tokenCreate'])->name('tokens.create');
        Route::post('/admin/token/{id}/cabut', [Sys::class, 'tokenRevoke'])->where(['id' => '[0-9]{1,18}'])->name('tokens.revoke');
        Route::get('/admin/whatsapp', [Wa::class, 'monitor'])->name('whatsapp');
        Route::post('/admin/whatsapp/{kind}/{id}/ulangi', [Wa::class, 'retry'])->whereIn('kind', ['pesan', 'foto', 'balasan'])->where(['id' => '[0-9]{1,18}'])->name('whatsapp.retry');
    });
});
require __DIR__.'/ipm.php';
require __DIR__.'/ultimate.php';
require __DIR__.'/v3.php';

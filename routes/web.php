<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DailyactivityController;
use App\Http\Controllers\ActivitiesController;
use App\Http\Controllers\LicensedappController;
use App\Http\Controllers\Exports_CKP;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;
use App\Http\Controllers\test;
use App\Http\Controllers\SuggestController;
use App\Http\Controllers\TempController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\KegiatanutamaController;
use App\Http\Controllers\AssigntimController;
use App\Http\Controllers\TimkerjaController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ApiTokenController;
use App\Http\Controllers\AdminSettingController;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', [ActivitiesController::class, 'index']);

Route::get('/logout', [AuthenticatedSessionController::class, 'destroy']);


Route::post('act/storebyteam', [ActivitiesController::class, 'storebyteam'])->name('act.storebyteam');
Route::get('act/createdbyteam', [ActivitiesController::class, 'createdbyteam'])->name('act.createdbyteam');
Route::get('act/indexkhi/export-to-excel/{bulan}/{tahun}', [ActivitiesController::class, 'indexkhiexportToExcel'])->name('indeks.khi.export.excel');
Route::get('act/filterMonthYear', [ActivitiesController::class, 'filterMonthYear'])->name('act.filterMonthYear');
Route::get('act/selftable', [ActivitiesController::class, 'selftable'])->name('act.selftable');
Route::get('act/monitoring', [ActivitiesController::class, 'monitoring'])->name('act.monitoring');
Route::get('act/allactivity/data', [ActivitiesController::class, 'allActivityData'])->name('act.allactivity.data');
Route::get('act/allactivity', [ActivitiesController::class, 'allActivity'])->name('act.allactivity');
Route::get('act/filterMonthYear2', [ActivitiesController::class, 'filterMonthYear2'])->name('act.filterMonthYear2');
Route::get('act/{id}/duplicate', [ActivitiesController::class, 'duplicate'])->name('act.duplicate');
Route::get('/recap/story', [ActivitiesController::class, 'showRecapStory']);
Route::resource('act', ActivitiesController::class);


Route::get('/api/active-notifications', [NotificationController::class, 'getActiveNotifications'])->name('notifications.active');


//soon to be deleted
Route::get('temp/getKegiatanutama/{project_id}', [TempController::class, 'getKegiatanutama'])->name('temp.getKegiatanutama');
Route::get('temp/getProject/{tim_kerja_id}', [TempController::class, 'getProject'])->name('temp.getProject');
Route::resource('temp', TempController::class);
//end of soon to be deleted

Route::get('timkerja/{timkerja}/salin', [TimkerjaController::class, 'salinPreview'])->name('timkerja.salin.preview');
Route::post('timkerja/{timkerja}/salin', [TimkerjaController::class, 'salinStore'])->name('timkerja.salin.store');
Route::resource('timkerja', TimkerjaController::class);


Route::get('assigntim/export-alokasi-tim', [AssigntimController::class, 'exportToExcel'])->name('assigntim.export.excel');
Route::get('assigntim/getKegiatanutama/{project_id}', [AssigntimController::class, 'getKegiatanutama'])->name('kegiatanutama.getKegiatanutama');
Route::post('assigntim/kelompok/kegiatan/{kegiatan}/anggota', [AssigntimController::class, 'tambahAnggota'])->name('assigntim.kelompok.anggota.store');
Route::post('assigntim/kelompok/kegiatan/{kegiatan}/anggota-bulk', [AssigntimController::class, 'tambahAnggotaBulk'])->name('assigntim.kelompok.anggota.bulk');
Route::post('assigntim/kelompok/proyek/{project}/kegiatan', [AssigntimController::class, 'tambahKegiatan'])->name('assigntim.kelompok.kegiatan.store');
Route::post('assigntim/kelompok/tim/{tim}/proyek', [AssigntimController::class, 'tambahProyek'])->name('assigntim.kelompok.proyek.store');
Route::patch('assigntim/kelompok/tim/{tim}', [AssigntimController::class, 'ubahNamaTim'])->name('assigntim.kelompok.tim.update');
Route::patch('assigntim/kelompok/proyek/{project}', [AssigntimController::class, 'ubahNamaProyek'])->name('assigntim.kelompok.proyek.update');
Route::patch('assigntim/kelompok/kegiatan/{kegiatan}', [AssigntimController::class, 'ubahNamaKegiatan'])->name('assigntim.kelompok.kegiatan.update');
Route::delete('assigntim/kelompok/proyek/{project}', [AssigntimController::class, 'hapusProyek'])->name('assigntim.kelompok.proyek.destroy');
Route::delete('assigntim/kelompok/kegiatan/{kegiatan}', [AssigntimController::class, 'hapusKegiatan'])->name('assigntim.kelompok.kegiatan.destroy');
Route::resource('assigntim', AssigntimController::class);

Route::resource('project', ProjectController::class);

Route::get('kegiatanutama/getProject/{tim_kerja_id}', [KegiatanutamaController::class, 'getProject'])->name('kegiatanutama.getProject');
Route::resource('kegiatanutama', KegiatanutamaController::class);

Route::middleware(['auth:sanctum', 'verified'])->get('/dashboard', function () {
    return view('dashboard');
})->name('dashboard');

Route::get('generateDocx', [ActivitiesController::class, 'generateDocx'])->name('act.generateDocx');

Route::get('act/export-quarter/{year}/{quarter}', [ActivitiesController::class, 'exportQuarter'])->name('act.exportQuarter');

Route::get('act/export-year/{year}', [ActivitiesController::class, 'exportYear'])->name('act.exportYear');

Route::get('export-to-excel/{tahun}/{bulan}', [Exports_CKP::class, 'exportToExcel'])->name('export.activities');

// Route::get('test', [test::class,'index']);

Route::resource('licensedapp', LicensedappController::class);

//Suggestion
// Public read-only link to show selected activities
Route::get('public-link/{token}', [ActivitiesController::class, 'publicLinkShow'])->name('public.link.show');

Route::get('/autocomplete/search', [SuggestController::class, 'search'])->name('autocomplete.search');

Route::resource('notif', NotificationController::class);

Route::post('/user/notification', [App\Http\Controllers\AuthController::class, 'updateNotification'])
    ->name('user.notification.update');




Route::middleware('auth')->group(function () {
    Route::get('api-tokens', [ApiTokenController::class, 'index'])->name('api-tokens.index');
    Route::post('api-tokens', [ApiTokenController::class, 'store'])->name('api-tokens.store');
    Route::delete('api-tokens/{id}', [ApiTokenController::class, 'destroy'])->name('api-tokens.destroy');
    Route::post('api-tokens/service', [ApiTokenController::class, 'storeService'])->name('api-tokens.service.store');
    Route::delete('api-tokens/service/{id}', [ApiTokenController::class, 'destroyService'])->name('api-tokens.service.destroy');
    Route::get('pengaturan-admin', [AdminSettingController::class, 'index'])->name('admin-settings.index');
    Route::put('pengaturan-admin', [AdminSettingController::class, 'update'])->name('admin-settings.update');
    Route::post('pengaturan-admin/hari-libur', [AdminSettingController::class, 'storeHoliday'])->name('admin-settings.holidays.store');
    Route::delete('pengaturan-admin/hari-libur/{id}', [AdminSettingController::class, 'destroyHoliday'])->name('admin-settings.holidays.destroy');
    Route::post('pengaturan-admin/hari-libur/impor', [AdminSettingController::class, 'previewImportHolidays'])->name('admin-settings.holidays.import.preview');
    Route::post('pengaturan-admin/hari-libur/impor/konfirmasi', [AdminSettingController::class, 'confirmImportHolidays'])->name('admin-settings.holidays.import.confirm');
    Route::post('pengaturan-admin/motivasi', [AdminSettingController::class, 'storeMotivasi'])->name('admin-settings.motivasi.store');
    Route::put('pengaturan-admin/motivasi/{id}', [AdminSettingController::class, 'updateMotivasi'])->name('admin-settings.motivasi.update');
    Route::post('pengaturan-admin/motivasi/{id}/aktif', [AdminSettingController::class, 'toggleMotivasi'])->name('admin-settings.motivasi.toggle');
    Route::delete('pengaturan-admin/motivasi/{id}', [AdminSettingController::class, 'destroyMotivasi'])->name('admin-settings.motivasi.destroy');
    Route::post('pengaturan-admin/motivasi/ambil-api', [AdminSettingController::class, 'previewMotivasiApi'])->name('admin-settings.motivasi.api.preview');
    Route::post('pengaturan-admin/motivasi/ambil-api/konfirmasi', [AdminSettingController::class, 'confirmMotivasiApi'])->name('admin-settings.motivasi.api.confirm');
});

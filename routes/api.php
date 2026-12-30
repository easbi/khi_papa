<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Api\V1\ActivityController as ApiActivityController;
use App\Http\Controllers\Api\V1\AuthController as ApiAuthController;
use App\Http\Controllers\Api\V1\MasterController as ApiMasterController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
| API general KHI v1 ada di prefix /v1 (dokumentasi: docs/api-v1.md).
| Route lama di bawah dipertahankan supaya aplikasi yang sudah memakai
| /login, /me, /user, /logout tidak putus.
|
*/

// Login API (lama dan v1 memakai handler yang sama):
// token Sanctum dengan abilities terbatas dan expiry 90 hari.
Route::middleware('throttle:5,1')->post('/login', [ApiAuthController::class, 'login']);
Route::middleware('throttle:5,1')->post('/v1/login', [ApiAuthController::class, 'login']);

Route::get('/authorize', [AuthController::class, 'redirectToProvider'])->name('oauth.authorize');
Route::post('/token', [AuthController::class, 'getToken'])->name('oauth.token');

Route::middleware('auth:sanctum')->get('/me', function (Request $request) {
    return response()->json($request->user());
});

Route::middleware('auth:sanctum')->post('/logout', function (Request $request) {
    $request->user()->currentAccessToken()->delete();

    return response()->json(['message' => 'Logged out']);
});

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

/*
|--------------------------------------------------------------------------
| API general KHI v1
|--------------------------------------------------------------------------
| Semua endpoint butuh token Sanctum (Authorization: Bearer <token>)
| dan memeriksa abilities token di controller:
|   master:read, activities:read, activities:create
| Data yang bisa diakses hanya milik pemilik token.
*/
Route::prefix('v1')->middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
    Route::get('/me', [ApiAuthController::class, 'me']);
    Route::post('/logout', [ApiAuthController::class, 'logout']);

    // Token layanan (aplikasi lain): verifikasi login pegawai dengan
    // batas ketat, dan master pegawai untuk sinkronisasi.
    Route::middleware('throttle:10,1')->post('/auth/verify', [ApiAuthController::class, 'verify']);
    Route::get('/master/employees', [ApiMasterController::class, 'employees']);

    Route::get('/master/tim-kerja', [ApiMasterController::class, 'timKerja']);
    Route::get('/master/projects', [ApiMasterController::class, 'projects']);
    Route::get('/master/kegiatan-utama', [ApiMasterController::class, 'kegiatanUtama']);
    Route::get('/master/assignments', [ApiMasterController::class, 'assignments']);

    Route::get('/activities', [ApiActivityController::class, 'index']);
    Route::post('/activities', [ApiActivityController::class, 'store']);
});

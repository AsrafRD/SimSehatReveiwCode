<?php

use App\Http\Controllers\AuthenticationController;
use App\Http\Controllers\JadwalKunjunganController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Reference module: Auth + Jadwal Kunjungan CRUD. Follow this pattern
| (route naming, controller method naming, middleware placement) for any
| additional module you scaffold in this sandbox.
|
*/

Route::post('/login', [AuthenticationController::class, 'login'])->middleware('throttle:5,1');

Route::middleware(['auth:sanctum'])->group(function () {
    Route::post('/logout', [AuthenticationController::class, 'logout']);

    Route::post('/jadwal-kunjungan', [JadwalKunjunganController::class, 'createJadwalKunjungan']);
    Route::get('/jadwal-kunjungan', [JadwalKunjunganController::class, 'getJadwalKunjungan']);
    Route::get('/jadwal-kunjungan/{id}', [JadwalKunjunganController::class, 'getJadwalKunjunganbyID']);
    Route::patch('/jadwal-kunjungan/{id}', [JadwalKunjunganController::class, 'updateJadwalKunjungan']);

    Route::middleware(['level:SUPERVISOR'])->group(function () {
        Route::delete('/jadwal-kunjungan/{id}', [JadwalKunjunganController::class, 'deleteJadwalKunjungan']);
    });
});

<?php

use App\Http\Controllers\Api\AbsensiController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MachineReportController;
use Illuminate\Support\Facades\Route;

// ── Reports (publik sementara, tambah auth:api jika perlu) ────────────────
Route::prefix('reports')->group(function () {
    Route::post('/',      [MachineReportController::class, 'store']);
    Route::get('/',       [MachineReportController::class, 'index']);
    Route::get('/{id}',   [MachineReportController::class, 'show']);
});

// ── Auth (publik) ─────────────────────────────────────────────────────────
Route::prefix('auth')->group(function () {
    Route::post('login',  [AuthController::class, 'login']);

    Route::middleware('auth:api')->group(function () {
        Route::post('logout',  [AuthController::class, 'logout']);
        Route::post('refresh', [AuthController::class, 'refresh']);
        Route::get('me',       [AuthController::class, 'me']);
    });
});

// ── Attendance (Android ShiftSnap) – tanpa auth agar offline-first tetap bisa ──
Route::prefix('attendance')->group(function () {
    Route::post('/', [AttendanceController::class, 'store']);
    Route::get('/',  [AttendanceController::class, 'index']);
});

// ── Absensi (Web AdminLTE, dilindungi JWT) ────────────────────────────────
Route::middleware('auth:api')->group(function () {
    Route::get('absensi',      [AbsensiController::class, 'index']);
    Route::post('absensi',     [AbsensiController::class, 'store']);
    Route::get('absensi/{id}', [AbsensiController::class, 'show']);
});

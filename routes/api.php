<?php

use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MachineReportController;
use App\Http\Controllers\Api\AttendanceSettingController;
use App\Http\Controllers\Api\FcmTokenController;
use App\Http\Controllers\Api\ClockController;
use Illuminate\Support\Facades\Route;

// ── Reports (dilindungi JWT) ─────────────────────────────────────────────
Route::middleware(['auth:api', 'throttle:30,1'])->prefix('reports')->group(function () {
    Route::post('/',      [MachineReportController::class, 'store']);
    Route::get('/',       [MachineReportController::class, 'index']);
    Route::get('/{id}',   [MachineReportController::class, 'show']);
});

// ── Auth (publik) ─────────────────────────────────────────────────────────
Route::prefix('auth')->group(function () {
    Route::post('login',  [AuthController::class, 'login'])->middleware('throttle:5,1');

    Route::middleware('auth:api')->group(function () {
        Route::post('logout',  [AuthController::class, 'logout']);
        Route::post('refresh', [AuthController::class, 'refresh']);
        Route::get('me',       [AuthController::class, 'me']);
    });
});

// ── Attendance (Android ShiftSnap, dilindungi JWT) ──────────────────────
Route::middleware(['auth:api', 'throttle:30,1'])->prefix('attendance')->group(function () {
    Route::post('/', [AttendanceController::class, 'store']);
    Route::get('/',  [AttendanceController::class, 'index']);
});

// ── Absensi (Web AdminLTE, dilindungi JWT) ────────────────────────────────
Route::middleware('auth:api')->group(function () {
    Route::get('absensi',      [AttendanceController::class, 'index']);
    Route::post('absensi',     [AttendanceController::class, 'store']);
    Route::get('absensi/{id}', [AttendanceController::class, 'show']);
});

// ── Pengaturan & Token FCM (dilindungi JWT) ─────────────────────────────
Route::middleware(['auth:api', 'throttle:30,1'])->group(function () {
    Route::post('fcm-token', [FcmTokenController::class, 'store']);
    Route::get('attendance-settings', [AttendanceSettingController::class, 'show']);
});

// ── Clock (dilindungi JWT) ───────────────────────────────────────────────
Route::middleware(['auth:api', 'throttle:30,1'])->group(function () {
    Route::post('clock-in',  [ClockController::class, 'clockIn']);
    Route::post('clock-out', [ClockController::class, 'clockOut']);
});

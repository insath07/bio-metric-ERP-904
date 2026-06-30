<?php

use App\Http\Controllers\Api\MobileAttendanceController;
use App\Http\Controllers\Api\MobileAuthController;
use App\Http\Controllers\Api\MobileBiometricController;
use Illuminate\Support\Facades\Route;

Route::post('/mobile/login', [MobileAuthController::class, 'login'])
    ->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/mobile/profile', [MobileAuthController::class, 'profile']);
    Route::post('/mobile/logout', [MobileAuthController::class, 'logout']);
    Route::post('/mobile/biometric/enrollment/validate', [MobileBiometricController::class, 'validateEnrollment']);
    Route::post('/mobile/biometric/register', [MobileBiometricController::class, 'register']);
    Route::get('/mobile/biometric/status', [MobileBiometricController::class, 'status']);

    Route::post('/attendance/qr/validate', [MobileAttendanceController::class, 'validateQr']);
    Route::post('/attendance/mark', [MobileAttendanceController::class, 'mark']);
    Route::get('/attendance/history', [MobileAttendanceController::class, 'history']);
});

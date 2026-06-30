<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BiometricEnrollmentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\QrAttendanceController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check() ? redirect()->route('dashboard') : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.submit');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'role:admin,hr,employee'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::get('/attendance/mark', [AttendanceController::class, 'mark'])->name('attendance.mark');
    Route::post('/attendance/record', [AttendanceController::class, 'record'])->name('attendance.record');
    Route::get('/attendance/qr/status/{token}', [QrAttendanceController::class, 'status'])->name('attendance.qr.status');

    Route::get('/leaves', [LeaveController::class, 'index'])->name('leaves.index');
    Route::get('/leaves/create', [LeaveController::class, 'create'])->name('leaves.create');
    Route::post('/leaves', [LeaveController::class, 'store'])->name('leaves.store');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export-csv', [ReportController::class, 'exportCsv'])->name('reports.exportCsv');
});

Route::middleware(['auth', 'role:admin,hr'])->group(function () {
    Route::get('/attendance/qr', [QrAttendanceController::class, 'index'])->name('attendance.qr');

    Route::get('/employees/{employee}/biometric-enrollment', [BiometricEnrollmentController::class, 'show'])->name('employees.biometric-enrollment');
    Route::get('/employees/{employee}/biometric-enrollment/status/{token}', [BiometricEnrollmentController::class, 'status'])->name('employees.biometric-enrollment.status');
    Route::post('/employees/{employee}/biometric-reset', [BiometricEnrollmentController::class, 'reset'])->name('employees.biometric-reset');
    Route::resource('employees', EmployeeController::class);
    Route::post('/leaves/{leave}/review', [LeaveController::class, 'review'])->name('leaves.review');
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
});

<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::post('/profile/photo', [ProfileController::class, 'updatePhoto'])->name('profile.photo.update');
    Route::get('/profile/photo', [ProfileController::class, 'photo'])->name('profile.photo');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/notifications/unread', [NotificationController::class, 'unread'])->name('notifications.unread');
    Route::get('/scan-camera', [AttendanceController::class, 'cameraScan'])->name('scan.camera');
    Route::get('/qr/scan/{user}/{token}', [AttendanceController::class, 'scanPage'])->name('attendance.scan');
    Route::post('/qr/area-check', [AttendanceController::class, 'checkOfficeArea'])->name('attendance.area.check');
    Route::post('/qr/location-check', [AttendanceController::class, 'verifyLocation'])->name('attendance.location.check');
    Route::post('/qr/scan', [AttendanceController::class, 'scanQR'])->name('scan.qr');
    Route::get('/attendance/{attendance}/selfie', [AttendanceController::class, 'showSelfie'])
        ->name('attendance.selfie.show');
    Route::get('/attendance/{attendance}/late-evidence', [AttendanceController::class, 'showLateEvidence'])
        ->name('attendance.late-evidence.show');
    Route::get('/attendance/{attendance}/absence-evidence', [LeaveController::class, 'showAbsenceEvidence'])
        ->name('attendance.absence-evidence.show');
    Route::get('/qr/generate/{user}', [AttendanceController::class, 'generateQR'])->middleware('admin')->name('qr.generate');
    Route::post('/qr/checkout/{id}', [AttendanceController::class, 'checkOut'])->name('qr.checkout');
    Route::get('/rekap', [AttendanceController::class, 'rekap'])->name('rekap');
    Route::get('/rekap/pdf', [AttendanceController::class, 'downloadRekapPdf'])->name('rekap.pdf');
    Route::get('/cuti', [LeaveController::class, 'index'])->name('leave.index');
    Route::post('/cuti', [LeaveController::class, 'store'])->name('leave.store');
    Route::get('/admin/cuti', [LeaveController::class, 'adminIndex'])->middleware('admin')->name('leave.admin');
    Route::post('/admin/cuti/{attendance}/approve', [LeaveController::class, 'approve'])->middleware('admin')->name('leave.approve');
    Route::post('/admin/cuti/{attendance}/reject', [LeaveController::class, 'reject'])->middleware('admin')->name('leave.reject');
    Route::middleware('admin')->group(function () {
        Route::resource('employees', EmployeeController::class);
    });
});

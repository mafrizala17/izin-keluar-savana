<?php

use App\Http\Controllers\Admin\AssessmentSettingController;
use App\Http\Controllers\Admin\DivisionController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PermitController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/profile', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/password', [PasswordController::class, 'update'])->name('password.update');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/charts', [DashboardController::class, 'charts'])->name('dashboard.charts');

    Route::middleware('permission:report.view')->prefix('reports')->name('reports.')->group(function (): void {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/export/excel', [ReportController::class, 'exportExcel'])->name('export.excel');
        Route::get('/export/pdf', [ReportController::class, 'exportPdf'])->name('export.pdf');
    });

    Route::get('/permits', [PermitController::class, 'index'])->name('permits.index');
    Route::get('/permits/create', [PermitController::class, 'create'])->name('permits.create');
    Route::post('/permits', [PermitController::class, 'store'])->name('permits.store');
    Route::get('/permits/{permit}', [PermitController::class, 'show'])->name('permits.show');
    Route::get('/permits/{permit}/pdf', [PermitController::class, 'downloadPdf'])->name('permits.pdf');
    Route::patch('/permits/{permit}/cancel', [PermitController::class, 'cancel'])->name('permits.cancel');
    Route::patch('/permits/{permit}/request-return', [PermitController::class, 'requestReturn'])->name('permits.request-return');

    Route::middleware('role:kepala_divisi|hrd')->prefix('approvals')->name('approvals.')->group(function (): void {
        Route::get('/', [ApprovalController::class, 'index'])->name('index');
        Route::post('/{permit}/approve', [ApprovalController::class, 'approve'])->name('approve');
        Route::post('/{permit}/reject', [ApprovalController::class, 'reject'])->name('reject');
    });

    Route::middleware('permission:permit.record-time')->prefix('attendance')->name('attendance.')->group(function (): void {
        Route::get('/', [AttendanceController::class, 'index'])->name('index');
        Route::patch('/{permit}/out', [AttendanceController::class, 'recordOut'])->name('out');
        Route::patch('/{permit}/in', [AttendanceController::class, 'recordIn'])->name('in');
        Route::patch('/{permit}/not-returned', [AttendanceController::class, 'markNotReturned'])->name('not-returned');
    });

    Route::prefix('admin')->name('admin.')->middleware('permission:master.manage')->group(function (): void {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
        Route::patch('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle-active');

        Route::get('/divisions', [DivisionController::class, 'index'])->name('divisions.index');
        Route::get('/divisions/create', [DivisionController::class, 'create'])->name('divisions.create');
        Route::post('/divisions', [DivisionController::class, 'store'])->name('divisions.store');
        Route::get('/divisions/{division}/edit', [DivisionController::class, 'edit'])->name('divisions.edit');
        Route::put('/divisions/{division}', [DivisionController::class, 'update'])->name('divisions.update');
        Route::patch('/divisions/{division}/toggle-active', [DivisionController::class, 'toggleActive'])->name('divisions.toggle-active');

        Route::get('/assessment-settings', [AssessmentSettingController::class, 'edit'])->name('assessment-settings.edit');
        Route::put('/assessment-settings', [AssessmentSettingController::class, 'update'])->name('assessment-settings.update');
    });
});

<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DivisionController;
use App\Http\Controllers\MeetingController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\PeriodController;
use App\Http\Controllers\RecruitmentController;
use App\Http\Controllers\SettingController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/tata-tertib/agree', [AuthController::class, 'agreeTataTertib'])->name('tata-tertib.agree');
    Route::post('/periods/switch', [PeriodController::class, 'switch'])->name('periods.switch');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/members', [MemberController::class, 'index'])->name('members.index');
    Route::middleware('period.role:ketua,wakil,sekretaris,koordinator')->group(function () {
        Route::post('/members', [MemberController::class, 'store'])->name('members.store');
        Route::put('/members/{memberPeriod}', [MemberController::class, 'update'])->name('members.update');
        Route::delete('/members/{memberPeriod}', [MemberController::class, 'destroy'])->name('members.destroy');
    });

    Route::get('/recruitments', [RecruitmentController::class, 'index'])->name('recruitments.index');
    Route::middleware('period.role:ketua,wakil,sekretaris,koordinator')->group(function () {
        Route::post('/recruitments', [RecruitmentController::class, 'store'])->name('recruitments.store');
        Route::put('/recruitments/{recruitment}', [RecruitmentController::class, 'update'])->name('recruitments.update');
        Route::delete('/recruitments/{recruitment}', [RecruitmentController::class, 'destroy'])->name('recruitments.destroy');
    });

    Route::get('/meetings', [MeetingController::class, 'index'])->name('meetings.index');
    Route::get('/meetings/{meeting}', [MeetingController::class, 'show'])->name('meetings.show');
    Route::middleware('period.role:ketua,wakil,sekretaris,koordinator')->group(function () {
        Route::post('/meetings', [MeetingController::class, 'store'])->name('meetings.store');
        Route::put('/meetings/{meeting}', [MeetingController::class, 'update'])->name('meetings.update');
        Route::delete('/meetings/{meeting}', [MeetingController::class, 'destroy'])->name('meetings.destroy');
        Route::post('/meetings/{meeting}/attendances', [MeetingController::class, 'saveAttendances'])->name('meetings.attendances.save');
    });

    Route::get('/periods', [PeriodController::class, 'index'])->name('periods.index');
    Route::middleware('period.role:ketua,wakil,sekretaris')->group(function () {
        Route::post('/periods', [PeriodController::class, 'store'])->name('periods.store');
        Route::put('/periods/{period}', [PeriodController::class, 'update'])->name('periods.update');
        Route::delete('/periods/{period}', [PeriodController::class, 'destroy'])->name('periods.destroy');
        Route::post('/periods/{period}/activate', [PeriodController::class, 'activate'])->name('periods.activate');
    });

    Route::get('/divisions', [DivisionController::class, 'index'])->name('divisions.index');
    Route::middleware('period.role:ketua,wakil,sekretaris')->group(function () {
        Route::post('/divisions', [DivisionController::class, 'store'])->name('divisions.store');
        Route::put('/divisions/{division}', [DivisionController::class, 'update'])->name('divisions.update');
        Route::delete('/divisions/{division}', [DivisionController::class, 'destroy'])->name('divisions.destroy');
    });

    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::middleware('period.role:ketua,wakil,sekretaris,bendahara')->group(function () {
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
        Route::post('/settings/custom', [SettingController::class, 'storeCustom'])->name('settings.custom.store');
        Route::delete('/settings/{setting}', [SettingController::class, 'destroy'])->name('settings.destroy');
    });

    Route::get('/audit-logs', [AuditLogController::class, 'index'])
        ->middleware('period.role:ketua,wakil,sekretaris')
        ->name('audit-logs.index');
});

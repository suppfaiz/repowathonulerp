<?php

use App\Modules\AbsensiPerizinan\Http\Controllers\AttendanceController;
use App\Modules\AbsensiPerizinan\Http\Controllers\PermissionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified.active', 'mfa.verified', 'force.password.change'])
    ->group(function (): void {
        Route::prefix('attendance')->name('attendance.')->group(function (): void {
            Route::get('/', [AttendanceController::class, 'index'])->name('index');
            Route::post('/', [AttendanceController::class, 'store'])->name('store');
        });

        Route::prefix('permissions')->name('permissions.')->group(function (): void {
            Route::get('/', [PermissionController::class, 'index'])->name('index');
            Route::post('/', [PermissionController::class, 'store'])->name('store');
            Route::post('/{studentPermission:public_id}/approve', [PermissionController::class, 'approve'])->name('approve');
            Route::post('/{studentPermission:public_id}/reject', [PermissionController::class, 'reject'])->name('reject');
            Route::post('/{studentPermission:public_id}/return', [PermissionController::class, 'recordReturn'])->name('return');
        });
    });

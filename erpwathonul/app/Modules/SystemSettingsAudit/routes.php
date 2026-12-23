<?php

use App\Modules\SystemSettingsAudit\Http\Controllers\AuditLogController;
use App\Modules\SystemSettingsAudit\Http\Controllers\BackupController;
use App\Modules\SystemSettingsAudit\Http\Controllers\BrandingAssetController;
use App\Modules\SystemSettingsAudit\Http\Controllers\SettingController;
use Illuminate\Support\Facades\Route;

Route::get('/branding/{asset}', [BrandingAssetController::class, 'show'])
    ->whereIn('asset', ['logo', 'favicon'])
    ->name('branding.asset');

Route::middleware(['auth', 'verified.active', 'mfa.verified', 'force.password.change'])->group(function (): void {
    Route::get('/system/settings', [SettingController::class, 'edit'])->name('system.settings.edit');
    Route::put('/system/settings', [SettingController::class, 'update'])->name('system.settings.update');

    Route::get('/system/audit-logs', [AuditLogController::class, 'index'])->name('system.audit-logs.index');

    Route::get('/system/backups', [BackupController::class, 'index'])->name('system.backups.index');
    Route::post('/system/backups/run', [BackupController::class, 'run'])->name('system.backups.run');
    Route::get('/system/backups/{backupLog}/download', [BackupController::class, 'download'])->name('system.backups.download');
});

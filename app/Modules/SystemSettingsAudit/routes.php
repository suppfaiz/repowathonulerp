<?php

use App\Modules\SystemSettingsAudit\Http\Controllers\AuditLogController;
use App\Modules\SystemSettingsAudit\Http\Controllers\BackupController;
use App\Modules\SystemSettingsAudit\Http\Controllers\BrandingAssetController;
use App\Modules\SystemSettingsAudit\Http\Controllers\EmailVerificationSettingController;
use App\Modules\SystemSettingsAudit\Http\Controllers\SettingController;
use Illuminate\Support\Facades\Route;

Route::get('/images/pesantren/wathonul-quran.png', [BrandingAssetController::class, 'emblem'])
    ->name('branding.emblem');

Route::get('/branding/{asset}', [BrandingAssetController::class, 'show'])
    ->whereIn('asset', ['logo', 'favicon'])
    ->name('branding.asset');

Route::middleware(['auth', 'verified.active', 'mfa.verified', 'force.password.change'])->group(function (): void {
    Route::get('/system/settings', [SettingController::class, 'edit'])->name('system.settings.edit');
    Route::put('/system/settings', [SettingController::class, 'update'])->name('system.settings.update');

    Route::prefix('/system/settings/email-code')->name('system.settings.email.')->group(function (): void {
        Route::get('/', [SettingController::class, 'editEmail'])->name('edit');
        Route::post('/send', [EmailVerificationSettingController::class, 'send'])->name('send');
        Route::post('/', [EmailVerificationSettingController::class, 'enable'])->name('enable');
        Route::delete('/', [EmailVerificationSettingController::class, 'disable'])->middleware('throttle:5,15')->name('disable');
    });

    Route::get('/system/audit-logs', [AuditLogController::class, 'index'])->name('system.audit-logs.index');

    Route::get('/system/backups', [BackupController::class, 'index'])->name('system.backups.index');
    Route::post('/system/backups/recovery-key', [BackupController::class, 'recoveryKey'])
        ->middleware('throttle:5,15,backup-key')->name('system.backups.key');
    Route::post('/system/backups/protect-existing', [BackupController::class, 'protectExisting'])
        ->middleware('throttle:5,1,backup-protect')->name('system.backups.protect');
    Route::post('/system/backups/run', [BackupController::class, 'run'])->name('system.backups.run');
    Route::get('/system/backups/{backupLog}/download', [BackupController::class, 'download'])->name('system.backups.download');
});

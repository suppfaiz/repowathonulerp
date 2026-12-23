<?php

namespace App\Modules\SystemSettingsAudit;

use App\Modules\SystemSettingsAudit\Console\Commands\CheckProductionCommand;
use App\Modules\SystemSettingsAudit\Console\Commands\RunBackupCommand;
use App\Modules\SystemSettingsAudit\Models\AuditLog;
use App\Modules\SystemSettingsAudit\Models\BackupLog;
use App\Modules\SystemSettingsAudit\Models\Setting;
use App\Modules\SystemSettingsAudit\Policies\AuditLogPolicy;
use App\Modules\SystemSettingsAudit\Policies\BackupLogPolicy;
use App\Modules\SystemSettingsAudit\Policies\SettingPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Registers SystemSettingsAudit routes, policies, commands, and Livewire components.
 */
class SystemSettingsAuditServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(Setting::class, SettingPolicy::class);
        Gate::policy(AuditLog::class, AuditLogPolicy::class);
        Gate::policy(BackupLog::class, BackupLogPolicy::class);

        if ($this->app->runningInConsole() && class_exists(RunBackupCommand::class)) {
            $this->commands([RunBackupCommand::class, CheckProductionCommand::class]);
        }

        if (file_exists(__DIR__.'/routes.php')) {
            Route::middleware('web')->group(__DIR__.'/routes.php');
        }

        if (class_exists(\Livewire\Livewire::class) && class_exists(\App\Modules\SystemSettingsAudit\Livewire\AuditLogViewer::class)) {
            \Livewire\Livewire::component('system-settings-audit.audit-log-viewer', \App\Modules\SystemSettingsAudit\Livewire\AuditLogViewer::class);
        }
    }
}

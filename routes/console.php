<?php

use App\Modules\SystemSettingsAudit\Services\SettingService;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Schema;

$scheduleTime = '02:00';
$backupEnabled = false;

try {
    if (Schema::hasTable('settings')) {
        $settingService = app(SettingService::class);
        $backupEnabled = (bool) $settingService->get('backup.enabled', true);
        $configuredTime = (string) $settingService->get('backup.schedule_time', '02:00');
        if (preg_match('/^\d{2}:\d{2}$/', $configuredTime)) {
            $scheduleTime = $configuredTime;
        }
    }
} catch (Throwable) {
    // Safe fallback before migrations exist.
}

if ($backupEnabled) {
    Schedule::command('erp:backup-run --trigger=scheduled')
        ->dailyAt($scheduleTime)
        ->withoutOverlapping();
}

Schedule::call(fn () => app(\App\Modules\WebsiteCms\Services\WebsiteChat::class)->pruneClosed())
    ->name('website-chat-prune')->hourly()->withoutOverlapping(10);

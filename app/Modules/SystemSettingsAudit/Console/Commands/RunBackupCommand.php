<?php

namespace App\Modules\SystemSettingsAudit\Console\Commands;

use App\Modules\SystemSettingsAudit\Services\BackupService;
use Illuminate\Console\Command;

/**
 * Artisan command invoked manually or by cPanel Cron Scheduler to create private backups.
 */
class RunBackupCommand extends Command
{
    protected $signature = 'erp:backup-run {--trigger=scheduled : Trigger source (scheduled or manual)}';

    protected $description = 'Menjalankan pencadangan database dan penyimpanan privat Pondok Pesantren';

    public function handle(BackupService $backupService): int
    {
        $trigger = in_array($this->option('trigger'), ['scheduled', 'manual'], true)
            ? (string) $this->option('trigger')
            : 'scheduled';

        $log = $backupService->runBackup(triggerType: $trigger);

        if ($log->status === 'completed') {
            $this->info("Backup selesai: {$log->file_path} ({$log->file_size_bytes} bytes)");

            return self::SUCCESS;
        }

        $this->error("Backup gagal: {$log->message}");

        return self::FAILURE;
    }
}

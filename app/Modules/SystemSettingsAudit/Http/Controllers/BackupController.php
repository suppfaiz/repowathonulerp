<?php

namespace App\Modules\SystemSettingsAudit\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SystemSettingsAudit\Models\BackupLog;
use App\Modules\SystemSettingsAudit\Services\BackupService;
use App\Modules\SystemSettingsAudit\Services\PrivateStorageService;
use App\Modules\SystemSettingsAudit\Services\SettingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BackupController extends Controller
{
    public function __construct(
        private readonly BackupService $backupService,
        private readonly PrivateStorageService $privateStorage,
        private readonly SettingService $settings,
    ) {
    }

    public function index(): View
    {
        Gate::authorize('viewAny', BackupLog::class);

        $backups = BackupLog::query()
            ->with('triggeredBy:id,name,username')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15);

        $latestCompleted = BackupLog::query()
            ->where('status', 'completed')
            ->latest('created_at')
            ->latest('id')
            ->first();

        return view('modules.system-settings-audit.backups.index', [
            'backups' => $backups,
            'latestCompleted' => $latestCompleted,
            'backupEnabled' => (bool) $this->settings->get('backup.enabled', true),
            'retentionDays' => (int) $this->settings->get('backup.retention_days', 14),
            'scheduleTime' => (string) $this->settings->get('backup.schedule_time', '02:00'),
            'cronCommand' => '/usr/local/bin/php '.escapeshellarg(base_path('artisan')).' schedule:run >> /dev/null 2>&1',
        ]);
    }

    public function run(Request $request): RedirectResponse
    {
        Gate::authorize('run', BackupLog::class);

        $backupLog = $this->backupService->runBackup('manual', $request->user());

        if ($backupLog->status !== 'completed') {
            return redirect()
                ->route('system.backups.index')
                ->with('error', 'Backup gagal dijalankan: '.($backupLog->message ?: 'Terjadi kesalahan internal.'));
        }

        return redirect()
            ->route('system.backups.index')
            ->with('status', 'Backup database & dokumen privat berhasil dibuat.');
    }

    public function download(BackupLog $backupLog): StreamedResponse
    {
        Gate::authorize('download', $backupLog);

        if ($backupLog->status !== 'completed' || ! $backupLog->file_path) {
            abort(404, 'Arsip backup tidak tersedia.');
        }

        return $this->privateStorage->streamPrivateFile(
            $backupLog->file_path,
            basename($backupLog->file_path),
            ['X-Content-Type-Options' => 'nosniff']
        );
    }
}

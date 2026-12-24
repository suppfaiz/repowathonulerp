<?php

namespace App\Modules\SystemSettingsAudit\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SystemSettingsAudit\Models\BackupLog;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use App\Modules\SystemSettingsAudit\Services\BackupService;
use App\Modules\SystemSettingsAudit\Services\ClamScanner;
use App\Modules\SystemSettingsAudit\Services\DocumentVault;
use App\Modules\SystemSettingsAudit\Services\EncryptedArchive;
use App\Modules\SystemSettingsAudit\Services\PrivateStorageService;
use App\Modules\SystemSettingsAudit\Services\ProtectionStatus;
use App\Modules\SystemSettingsAudit\Services\SettingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BackupController extends Controller
{
    public function __construct(
        private readonly BackupService $backupService,
        private readonly AuditLogService $audit,
        private readonly PrivateStorageService $privateStorage,
        private readonly SettingService $settings,
    ) {
    }

    public function index(ProtectionStatus $status, ClamScanner $scanner): View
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
            'checks' => $status->checks($scanner),
            'alerts' => $status->alerts(),
            'backups' => $backups,
            'latestCompleted' => $latestCompleted,
            'backupEnabled' => (bool) $this->settings->get('backup.enabled', true),
            'retentionDays' => (int) $this->settings->get('backup.retention_days', 14),
            'scheduleTime' => (string) $this->settings->get('backup.schedule_time', '02:00'),
            'cronCommand' => $this->cronCommand(),
        ]);
    }

    private function cronCommand(): ?string
    {
        // This is a copyable cPanel example only. Shared hosts can disable shell functions.
        $artisan = base_path('artisan');
        if (! preg_match('~\A/[A-Za-z0-9_./ -]+\z~', $artisan)) {
            return null;
        }

        return "/usr/local/bin/php '{$artisan}' schedule:run >> /dev/null 2>&1";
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

    private function confirmAdministrator(Request $request): void
    {
        Gate::authorize('run', BackupLog::class);
        abort_unless($request->user()->isSuperAdmin(), 403);
        $request->validate(['current_password' => ['required', 'string', 'current_password:web']]);
    }

    public function recoveryKey(Request $request): StreamedResponse
    {
        $this->confirmAdministrator($request);
        $this->audit->record('backup.key_downloaded', 'backups', 'Super Administrator mengunduh kata sandi ZIP.');
        return response()->streamDownload(static function (): void {
            echo EncryptedArchive::password()."\n";
        }, 'kata-sandi-backup.txt', [
            'Content-Type' => 'text/plain',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function protectExisting(Request $request, DocumentVault $vault): RedirectResponse
    {
        $this->confirmAdministrator($request);
        $request->validate(['confirmed' => ['accepted']]);
        $backup = BackupLog::query()->where('status', 'completed')->where('file_path', 'like', 'backups/%-aes256.zip')
            ->where('created_at', '>=', now()->subDay())->latest('id')->first();
        if (! $backup || ! Storage::disk('local')->exists($backup->file_path)) {
            return back()->with('error', 'Buat dan simpan backup terenkripsi baru terlebih dahulu (maksimal 24 jam terakhir).');
        }

        try {
            $count = Cache::lock('protect-existing-documents', 300)->get(fn () => $vault->upgrade());
        } catch (\Throwable $e) {
            report($e);
            return back()->with('error', 'Enkripsi dihentikan. Periksa izin, ruang penyimpanan dan log sebelum melanjutkan.');
        }
        if ($count === false) {
            return back()->with('error', 'Enkripsi sedang berjalan. Tunggu hingga selesai.');
        }

        $this->audit->record('documents.protected', 'security', "Enkripsi berkas lama selesai untuk {$count} berkas.");
        return back()->with('status', "{$count} berkas lama dienkripsi. ".($count === 10 ? 'Jalankan lagi untuk melanjutkan.' : 'Tidak ada berkas lain dalam antrean.'));
    }

    public function download(BackupLog $backupLog): StreamedResponse
    {
        Gate::authorize('download', $backupLog);

        if ($backupLog->status !== 'completed' || ! $backupLog->file_path) {
            abort(404, 'Arsip backup tidak tersedia.');
        }

        abort_unless(str_starts_with($backupLog->file_path, 'backups/'), 404);
        $this->audit->record(
            'backup.downloaded',
            'backups',
            'Unduhan arsip backup diizinkan.',
            auditableType: BackupLog::class,
            auditableId: (string) $backupLog->id
        );

        return $this->privateStorage->streamPrivateFile(
            $backupLog->file_path,
            basename($backupLog->file_path),
            ['X-Content-Type-Options' => 'nosniff']
        );
    }
}

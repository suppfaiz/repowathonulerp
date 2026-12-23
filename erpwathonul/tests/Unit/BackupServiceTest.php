<?php

namespace Tests\Unit;

use App\Modules\SystemSettingsAudit\Models\BackupLog;
use App\Modules\SystemSettingsAudit\Services\BackupService;
use Database\Seeders\PondokSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class BackupServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PondokSettingSeeder::class);
    }

    public function test_runs_backup_with_pdo_dump_zip_archive_and_prunes_expired_backups(): void
    {
        Storage::disk('local')->put('branding/sample.txt', 'logo-content');

        $service = app(BackupService::class);
        $log = $service->runBackup(triggerType: 'manual');

        $this->assertSame('completed', $log->status);
        $this->assertNotNull($log->file_path);
        $this->assertGreaterThan(0, $log->file_size_bytes);
        Storage::disk('local')->assertExists($log->file_path);

        $fullZipPath = Storage::disk('local')->path($log->file_path);
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($fullZipPath) === true);
        $this->assertNotFalse($zip->locateName('database.sql'));
        $this->assertNotFalse($zip->locateName('private-files/branding/sample.txt'));
        $zip->close();

        // Create an expired backup record + file and verify pruning removes it.
        Storage::disk('local')->put('backups/expired-old.zip', 'old-zip');
        $expired = BackupLog::query()->create([
            'trigger_type' => 'scheduled',
            'scope' => 'full',
            'disk' => 'local',
            'file_path' => 'backups/expired-old.zip',
            'file_size_bytes' => 7,
            'status' => 'completed',
            'expires_at' => now()->subDay(),
            'created_at' => now()->subDays(15),
        ]);

        $prunedCount = $service->pruneExpiredBackups();
        $this->assertSame(1, $prunedCount);
        $this->assertSame('pruned', $expired->fresh()->status);
        Storage::disk('local')->assertMissing('backups/expired-old.zip');

        // Cleanup test archive and sample file.
        Storage::disk('local')->delete([$log->file_path, 'branding/sample.txt']);
    }
}

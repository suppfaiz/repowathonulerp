<?php

namespace Tests\Feature\SystemSettingsAudit;

use App\Modules\SystemSettingsAudit\Services\BackupService;
use Database\Seeders\PondokSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class ProductionReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_only_serves_configured_https_origin(): void
    {
        $this->app['env'] = 'production';
        config(['app.url' => 'https://pondok.test/']);

        $this->get('http://pondok.test/up')->assertForbidden();
        $this->get('https://other.test/up')->assertForbidden();
        $this->get('https://pondok.test/up')->assertOk();
    }

    public function test_incomplete_configuration_fails_without_printing_secrets(): void
    {
        config(['mail.mailers.smtp.password' => 'do-not-print-this']);

        $this->artisan('erp:check-production')
            ->expectsOutputToContain('[PERIKSA] Konfigurasi SMTP')
            ->expectsOutputToContain('[PERIKSA] Rekening')
            ->doesntExpectOutputToContain('do-not-print-this')
            ->assertFailed();
    }

    public function test_backup_includes_private_files_but_excludes_links_and_older_archives(): void
    {
        Storage::fake('local');
        $this->seed(PondokSettingSeeder::class);
        $disk = Storage::disk('local');
        $disk->put('finance/transfers/sample.pdf', 'proof');
        $disk->put('backups/old.zip', 'older');
        symlink($disk->path('backups/old.zip'), $disk->path('link.zip'));

        $backup = app(BackupService::class)->runBackup('scheduled');
        $this->assertSame('completed', $backup->status);
        $path = $disk->path($backup->file_path);
        $this->assertSame(0600, fileperms($path) & 0777);
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($path));
        $this->assertFalse($zip->getFromName('database.sql'));
        $this->assertFalse($zip->getFromName('private-files/finance/transfers/sample.pdf'));
        foreach ([0, 1] as $index) {
            $this->assertSame(ZipArchive::EM_AES_256, $zip->statIndex($index)['encryption_method']);
        }
        $this->assertTrue($zip->setPassword(\App\Modules\SystemSettingsAudit\Services\EncryptedArchive::password()));
        $this->assertStringContainsString('CREATE TABLE', $zip->getFromName('database.sql'));
        $this->assertSame('proof', $zip->getFromName('private-files/finance/transfers/sample.pdf'));
        $this->assertSame(2, $zip->numFiles);
        $zip->close();
        $this->assertCount(2, $disk->files('backups'));
    }
}

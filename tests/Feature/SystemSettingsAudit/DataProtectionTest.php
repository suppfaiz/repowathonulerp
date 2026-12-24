<?php

namespace Tests\Feature\SystemSettingsAudit;

use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\MasterDataSantri\Services\StudentImportService;
use App\Modules\SystemSettingsAudit\Services\BackupService;
use App\Modules\SystemSettingsAudit\Services\ClamScanner;
use App\Modules\SystemSettingsAudit\Services\DocumentVault;
use App\Modules\SystemSettingsAudit\Services\EncryptedArchive;
use App\Modules\SystemSettingsAudit\Services\PrivateStorageService;
use Database\Seeders\PondokSettingSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\TestCase;

class DataProtectionTest extends TestCase
{
    use RefreshDatabase;

    private const PDF = "%PDF-1.4\nDokumen uji privat\n%%EOF";

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config(['protection.clamd_socket' => null]);
        $this->seed([RolePermissionSeeder::class, PondokSettingSeeder::class]);
    }

    private function user(string $slug): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', $slug)->firstOrFail());

        return $user;
    }

    public function test_backup_page_remains_available_when_the_host_blocks_optional_checks(): void
    {
        $this->mock(ClamScanner::class)->shouldReceive('available')->once()
            ->andThrow(new \RuntimeException('Socket restricted by hosting'));

        $this->actingAs($this->user('super-administrator'))->get('/system/backups')
            ->assertOk()
            ->assertSee('Jalankan Backup Sekarang')
            ->assertSee('Riwayat Eksekusi Backup')
            ->assertSee('schedule:run')
            ->assertDontSee('Socket restricted by hosting')
            ->assertViewHas('checks', fn (array $checks) => $checks['Antivirus ClamAV dapat dihubungi'] === false);
    }

    public function test_private_bytes_are_encrypted_and_ppdb_conversion_rebinds_the_storage_path(): void
    {
        $storage = app(PrivateStorageService::class);
        $vault = app(DocumentVault::class);
        $disk = Storage::disk('local');
        $path = $storage->storePrivateDocument(UploadedFile::fake()->createWithContent('uji.pdf', self::PDF), 'ppdb/documents')['path'];
        $this->assertStringNotContainsString('Dokumen uji privat', $disk->get($path));
        $this->assertSame(self::PDF, $storage->readPrivateContents($path));
        $target = 'documents/converted-sealed.pdf';
        $vault->copy($path, $target);
        $this->assertNotSame($disk->get($path), $disk->get($target));
        $response = $storage->streamPrivateFile($target, 'uji.pdf');
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        ob_start();
        $response->sendContent();
        $this->assertSame(self::PDF, ob_get_clean());
        $this->expectException(DecryptException::class);
        $vault->open($target, $disk->get($path));
    }

    public function test_unavailable_scanner_warns_administrators_without_disclosing_filenames(): void
    {
        $storage = app(PrivateStorageService::class);
        $file = UploadedFile::fake()->createWithContent('nama-pribadi.pdf', self::PDF);
        $path = $storage->storePrivateDocument($file, 'finance/transfers')['path'];
        $this->assertSame(self::PDF, $storage->readPrivateContents($path));
        $this->assertDatabaseHas('audit_logs', ['event' => 'upload.unscanned']);
        $this->assertStringNotContainsString('nama-pribadi', DB::table('audit_logs')->get()->toJson());
        $this->actingAs($this->user('administrator-pondok'))->get('/dashboard')->assertOk()->assertSee('1 unggahan belum dipindai antivirus');
        $this->actingAs($this->user('wali-santri'))->get('/dashboard')->assertOk()->assertDontSee('unggahan belum dipindai antivirus');
    }

    public function test_scanner_rejection_leaves_no_file_and_preserves_audit_after_rollback(): void
    {
        $this->mock(ClamScanner::class)->shouldReceive('scan')->twice()->andReturn(ClamScanner::INFECTED);
        try {
            DB::transaction(fn () => app(PrivateStorageService::class)->storePrivateDocument(
                UploadedFile::fake()->createWithContent('uji.pdf', self::PDF)
            ));
            $this->fail('Unggahan seharusnya ditolak.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('antivirus', $e->getMessage());
        }
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertDatabaseHas('audit_logs', ['event' => 'upload.blocked']);
        $result = app(StudentImportService::class)->import(UploadedFile::fake()->createWithContent('uji.csv', 'nis,nisn'), $this->user('super-administrator'));
        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('antivirus', $result['errors'][0]);
    }

    public function test_clean_upload_and_old_files_are_readable_but_sealed_files_require_a_valid_envelope(): void
    {
        $this->mock(ClamScanner::class)->shouldReceive('scan')->once()->with(self::PDF)->andReturn(ClamScanner::CLEAN);
        $storage = app(PrivateStorageService::class);
        $path = $storage->storePrivateDocument(UploadedFile::fake()->createWithContent('uji.pdf', self::PDF))['path'];
        $this->assertDatabaseMissing('audit_logs', ['event' => 'upload.unscanned']);
        Storage::disk('local')->put('documents/legacy.pdf', self::PDF);
        $this->assertSame(self::PDF, $storage->readPrivateContents('documents/legacy.pdf'));
        Storage::disk('local')->put($path, self::PDF);
        $this->expectException(DecryptException::class);
        $storage->readPrivateContents($path);
    }

    public function test_recovery_password_and_batch_upgrade_require_super_admin_and_reauthentication(): void
    {
        $disk = Storage::disk('local');
        $disk->put('documents/legacy.pdf', self::PDF);
        $data = ['current_password' => 'Password123!', 'confirmed' => '1'];
        $this->actingAs($this->user('administrator-pondok'))->get('/system/backups')->assertOk()->assertDontSee('Unduh kata sandi ZIP');
        $this->post('/system/backups/recovery-key', $data)->assertForbidden();
        $this->post('/system/backups/protect-existing', $data)->assertForbidden();
        $admin = $this->user('super-administrator');
        $this->actingAs($admin)->get('/system/backups')->assertOk()->assertSee('Unduh kata sandi ZIP')->assertDontSee(EncryptedArchive::password());
        $this->post('/system/backups/recovery-key', ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->post('/system/backups/protect-existing', $data)->assertSessionHas('error');
        $this->assertSame(self::PDF, $disk->get('documents/legacy.pdf'));
        $key = $this->post('/system/backups/recovery-key', $data)->assertOk()->assertDownload('kata-sandi-backup.txt');
        $this->assertSame(EncryptedArchive::password(), trim($key->streamedContent()));
        $this->assertTrue($key->headers->hasCacheControlDirective('no-store'));
        $this->assertStringNotContainsString(EncryptedArchive::password(), DB::table('audit_logs')->get()->toJson());
        $this->assertSame('completed', app(BackupService::class)->runBackup('manual', $admin)->status);
        $this->post('/system/backups/protect-existing', $data)->assertSessionHas('status');
        $this->assertNotSame(self::PDF, $disk->get('documents/legacy.pdf'));
        $this->assertSame(self::PDF, app(PrivateStorageService::class)->readPrivateContents('documents/legacy.pdf'));
        $this->assertSame(0, app(DocumentVault::class)->upgrade());
    }
}

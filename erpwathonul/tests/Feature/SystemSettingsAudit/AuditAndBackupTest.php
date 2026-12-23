<?php

namespace Tests\Feature\SystemSettingsAudit;

use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\SystemSettingsAudit\Livewire\AuditLogViewer;
use App\Modules\SystemSettingsAudit\Models\AuditLog;
use Database\Seeders\PondokSettingSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use LogicException;
use Tests\TestCase;

class AuditAndBackupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, PondokSettingSeeder::class]);
    }

    public function test_audit_log_is_immutable_and_only_accessible_to_authorized_roles(): void
    {
        $log = AuditLog::query()->create([
            'actor_name' => 'Tester',
            'event' => 'auth.login',
            'module' => 'auth',
            'description' => 'Sample audit log entry',
            'created_at' => now(),
        ]);

        $this->expectException(LogicException::class);
        $log->update(['description' => 'Tampered']);
    }

    public function test_audit_log_delete_is_also_blocked(): void
    {
        $log = AuditLog::query()->create([
            'actor_name' => 'Tester',
            'event' => 'auth.login',
            'module' => 'auth',
            'description' => 'Sample audit log entry',
            'created_at' => now(),
        ]);

        $this->expectException(LogicException::class);
        $log->delete();
    }

    public function test_audit_log_viewer_authorization_and_thousand_plus_record_filtering(): void
    {
        $pengasuh = $this->createUserWithRole('pengasuh');
        $guru = $this->createUserWithRole('guru-ustaz');

        $this->actingAs($guru)->get('/system/audit-logs')->assertForbidden();
        $this->actingAs($pengasuh)->get('/system/audit-logs')->assertOk();

        $rows = [];
        $now = now();
        for ($i = 1; $i <= 1050; $i++) {
            $rows[] = [
                'actor_name' => "Actor {$i}",
                'event' => $i === 1042 ? 'setting.updated' : 'auth.login',
                'module' => $i === 1042 ? 'settings' : 'auth',
                'description' => "Audit event number {$i}",
                'created_at' => $now,
            ];
        }
        foreach (array_chunk($rows, 250) as $chunk) {
            DB::table('audit_logs')->insert($chunk);
        }

        $start = microtime(true);
        Livewire::actingAs($pengasuh)
            ->test(AuditLogViewer::class)
            ->set('search', 'Audit event number 1042')
            ->set('moduleFilter', 'settings')
            ->assertSee('Audit event number 1042');

        $this->assertLessThan(2.0, microtime(true) - $start);
    }

    public function test_only_super_admin_can_trigger_and_download_backups_while_admin_pondok_can_view_logs(): void
    {
        $superAdmin = $this->createUserWithRole('super-administrator');
        $adminPondok = $this->createUserWithRole('administrator-pondok');
        $guru = $this->createUserWithRole('guru-ustaz');

        $this->actingAs($guru)->get('/system/backups')->assertForbidden();
        $this->actingAs($adminPondok)->get('/system/backups')->assertOk();
        $this->actingAs($adminPondok)->post('/system/backups/run')->assertForbidden();

        $this->actingAs($superAdmin)
            ->post('/system/backups/run')
            ->assertRedirect('/system/backups');

        $backup = \App\Modules\SystemSettingsAudit\Models\BackupLog::query()->latest('id')->firstOrFail();
        $this->assertSame('completed', $backup->status);

        // Administrator Pondok cannot download raw private archive.
        $this->actingAs($adminPondok)
            ->get("/system/backups/{$backup->id}/download")
            ->assertForbidden();

        // Super Administrator can stream download from private disk.
        $this->actingAs($superAdmin)
            ->get("/system/backups/{$backup->id}/download")
            ->assertOk();

        // Cleanup generated test zip.
        if ($backup->file_path) {
            Storage::disk('local')->delete($backup->file_path);
        }
    }

    private function createUserWithRole(string $slug): User
    {
        $role = Role::query()->where('slug', $slug)->firstOrFail();
        $user = User::factory()->create();
        $user->roles()->attach($role->id);

        return $user;
    }
}

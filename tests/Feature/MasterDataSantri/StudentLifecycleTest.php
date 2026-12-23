<?php

namespace Tests\Feature\MasterDataSantri;

use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\MasterDataSantri\Livewire\StudentDirectory;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\SystemSettingsAudit\Models\AuditLog;
use Database\Seeders\EducationUnitSeeder;
use Database\Seeders\MasterDataPermissionSeeder;
use Database\Seeders\PondokSettingSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class StudentLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RolePermissionSeeder::class,
            MasterDataPermissionSeeder::class,
            PondokSettingSeeder::class,
            EducationUnitSeeder::class,
        ]);
    }

    public function test_admin_akademik_can_create_update_nis_without_changing_public_id_archive_and_restore(): void
    {
        $admin = $this->createUserWithRole('admin-akademik');
        $mts = EducationUnit::query()->where('code', 'MTs')->firstOrFail();
        $ma = EducationUnit::query()->where('code', 'MA')->firstOrFail();

        $this->actingAs($admin)
            ->post('/master-data/students', [
                'nis' => '20260001',
                'nisn' => '0098765432',
                'full_name' => 'Ahmad Fauzi',
                'gender' => 'L',
                'birth_place' => 'Garut',
                'birth_date' => '2012-05-14',
                'education_unit_id' => $mts->id,
                'entry_year' => 2026,
                'status' => 'aktif',
                'current_class_label' => 'VII-A',
                'current_dormitory_label' => 'Al-Fatih 02',
                'city' => 'Garut',
            ])
            ->assertRedirect();

        $student = Student::query()->where('nis', '20260001')->firstOrFail();
        $originalPublicId = $student->public_id;
        $this->assertNotEmpty($originalPublicId);

        // Edit NIS & unit: immutable public_id must stay identical, and audit log must capture diffs.
        $this->actingAs($admin)
            ->put("/master-data/students/{$student->public_id}", [
                'nis' => '20269999',
                'nisn' => '0098765432',
                'full_name' => 'Ahmad Fauzi Putra',
                'gender' => 'L',
                'birth_place' => 'Garut',
                'birth_date' => '2012-05-14',
                'education_unit_id' => $ma->id,
                'entry_year' => 2026,
                'status' => 'cuti',
                'current_class_label' => 'X-A',
                'current_dormitory_label' => 'Al-Fatih 05',
                'expected_updated_at' => $student->updated_at?->toIso8601String(),
            ])
            ->assertRedirect("/master-data/students/{$student->public_id}");

        $student->refresh();
        $this->assertSame($originalPublicId, $student->public_id);
        $this->assertSame('20269999', $student->nis);
        $this->assertSame('cuti', $student->status);
        $this->assertSame($ma->id, $student->education_unit_id);
        $this->assertNotNull($student->status_changed_at);

        $updateAudit = AuditLog::query()
            ->where('event', 'student.updated')
            ->where('auditable_id', (string) $student->id)
            ->latest('id')
            ->firstOrFail();
        $this->assertSame('20260001', $updateAudit->old_values['nis'] ?? null);
        $this->assertSame('20269999', $updateAudit->new_values['nis'] ?? null);

        // Archive (soft delete) preserves record and public_id.
        $this->actingAs($admin)
            ->delete("/master-data/students/{$student->public_id}")
            ->assertRedirect('/master-data/students');

        $this->assertSoftDeleted('students', ['id' => $student->id]);

        // Restore brings it back intact.
        $this->actingAs($admin)
            ->post("/master-data/students/{$student->public_id}/restore")
            ->assertRedirect("/master-data/students/{$student->public_id}");

        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'public_id' => $originalPublicId,
            'deleted_at' => null,
        ]);
    }

    public function test_concurrent_student_edit_with_stale_timestamp_is_rejected(): void
    {
        $admin = $this->createUserWithRole('admin-akademik');
        $student = Student::factory()->create(['full_name' => 'Nama Awal']);
        $staleTimestamp = $student->updated_at?->copy()->subMinutes(5)->toIso8601String();

        $this->actingAs($admin)
            ->from("/master-data/students/{$student->public_id}/edit")
            ->put("/master-data/students/{$student->public_id}", [
                'nis' => $student->nis,
                'full_name' => 'Nama Terlambat',
                'gender' => $student->gender,
                'birth_date' => $student->birth_date->format('Y-m-d'),
                'education_unit_id' => $student->education_unit_id,
                'entry_year' => $student->entry_year,
                'status' => $student->status,
                'expected_updated_at' => $staleTimestamp,
            ])
            ->assertSessionHasErrors('expected_updated_at');

        $this->assertSame('Nama Awal', $student->fresh()->full_name);
    }

    public function test_unauthorized_role_cannot_create_update_or_archive_students(): void
    {
        $bendahara = $this->createUserWithRole('bendahara');
        $student = Student::factory()->create();

        $this->actingAs($bendahara)->get('/master-data/students')->assertOk();
        $this->actingAs($bendahara)->get('/master-data/students/create')->assertForbidden();
        $this->actingAs($bendahara)->post('/master-data/students', [])->assertForbidden();
        $this->actingAs($bendahara)->get("/master-data/students/{$student->public_id}/edit")->assertForbidden();
        $this->actingAs($bendahara)->delete("/master-data/students/{$student->public_id}")->assertForbidden();
    }

    public function test_student_directory_paginates_and_filters_two_thousand_plus_records_without_n_plus_one(): void
    {
        $admin = $this->createUserWithRole('admin-akademik');
        $mts = EducationUnit::query()->where('code', 'MTs')->firstOrFail();

        Student::factory()->count(2010)->create([
            'education_unit_id' => $mts->id,
            'entry_year' => 2025,
            'status' => 'aktif',
        ]);

        Student::factory()->create([
            'education_unit_id' => $mts->id,
            'nis' => 'UNIQUE-2026-FINDME',
            'full_name' => 'Santri Target Pencarian',
            'entry_year' => 2026,
            'status' => 'aktif',
        ]);

        DB::enableQueryLog();
        $start = microtime(true);

        Livewire::actingAs($admin)
            ->test(StudentDirectory::class)
            ->set('search', 'UNIQUE-2026-FINDME')
            ->assertSee('Santri Target Pencarian');

        $elapsed = microtime(true) - $start;
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertLessThan(2.0, $elapsed);
        $this->assertLessThan(15, count($queries));
    }

    private function createUserWithRole(string $slug): User
    {
        $role = Role::query()->where('slug', $slug)->firstOrFail();
        $user = User::factory()->create();
        $user->roles()->attach($role->id);

        return $user;
    }
}

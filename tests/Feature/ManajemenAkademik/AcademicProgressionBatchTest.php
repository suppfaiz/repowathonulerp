<?php

namespace Tests\Feature\ManajemenAkademik;

use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\AcademicProgressionBatch;
use App\Modules\ManajemenAkademik\Models\AcademicYear;
use App\Modules\ManajemenAkademik\Models\Classroom;
use App\Modules\ManajemenAkademik\Models\StudentEnrollment;
use App\Modules\ManajemenAkademik\Services\StudentPlacementService;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\MasterDataSantri\Models\Student;
use Database\Seeders\AcademicBaselineSeeder;
use Database\Seeders\AcademicPermissionSeeder;
use Database\Seeders\EducationUnitSeeder;
use Database\Seeders\MasterDataPermissionSeeder;
use Database\Seeders\PondokSettingSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicProgressionBatchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RolePermissionSeeder::class,
            MasterDataPermissionSeeder::class,
            AcademicPermissionSeeder::class,
            PondokSettingSeeder::class,
            EducationUnitSeeder::class,
            AcademicBaselineSeeder::class,
        ]);
    }

    public function test_admin_akademik_can_promote_and_retain_batch_with_atomic_capacity_rollback(): void
    {
        $admin = $this->createUserWithRole('admin-akademik');
        $yearSource = AcademicYear::query()->active()->firstOrFail();
        $yearTarget = AcademicYear::factory()->create([
            'code' => '2027-2028',
            'name' => 'Tahun Ajaran 2027/2028',
            'start_date' => '2027-07-01',
            'end_date' => '2028-06-30',
        ]);
        $mts = EducationUnit::query()->where('code', 'MTs')->firstOrFail();

        $source7A = Classroom::factory()->create([
            'academic_year_id' => $yearSource->id,
            'education_unit_id' => $mts->id,
            'name' => 'MTs 7A',
            'grade_level' => '7',
            'grade_order' => 7,
            'capacity' => 30,
        ]);
        $target8A = Classroom::factory()->create([
            'academic_year_id' => $yearTarget->id,
            'education_unit_id' => $mts->id,
            'name' => 'MTs 8A',
            'grade_level' => '8',
            'grade_order' => 8,
            'capacity' => 1,
        ]);
        $target7Retain = Classroom::factory()->create([
            'academic_year_id' => $yearTarget->id,
            'education_unit_id' => $mts->id,
            'name' => 'MTs 7A (2027)',
            'grade_level' => '7',
            'grade_order' => 7,
            'capacity' => 30,
        ]);

        $student1 = Student::factory()->create(['education_unit_id' => $mts->id, 'full_name' => 'Santri Naik Satu', 'status' => 'aktif']);
        $student2 = Student::factory()->create(['education_unit_id' => $mts->id, 'full_name' => 'Santri Naik Dua', 'status' => 'aktif']);
        $student3 = Student::factory()->create(['education_unit_id' => $mts->id, 'full_name' => 'Santri Tinggal Kelas', 'status' => 'aktif']);

        $placement = app(StudentPlacementService::class);
        $enr1 = $placement->place($source7A, $student1, [], $admin);
        $enr2 = $placement->place($source7A, $student2, [], $admin);
        $enr3 = $placement->place($source7A, $student3, [], $admin);

        // Attempt promoting 2 students into target8A whose capacity is 1 -> must roll back completely
        $this->actingAs($admin)
            ->post('/academic/progression/promote', [
                'source_classroom_id' => $source7A->id,
                'target_classroom_id' => $target8A->id,
                'promoted_enrollment_ids' => [$enr1->id, $enr2->id],
            ])
            ->assertSessionHasErrors('target_classroom_id');

        $this->assertSame(0, AcademicProgressionBatch::query()->count());
        $this->assertSame(StudentEnrollment::STATUS_ACTIVE, $enr1->fresh()->status);
        $this->assertSame(StudentEnrollment::STATUS_ACTIVE, $enr2->fresh()->status);

        // Expand capacity to 30 and promote 2 + retain 1 in one atomic batch
        $target8A->update(['capacity' => 30]);

        $this->actingAs($admin)
            ->post('/academic/progression/promote', [
                'source_classroom_id' => $source7A->id,
                'target_classroom_id' => $target8A->id,
                'retained_target_classroom_id' => $target7Retain->id,
                'promoted_enrollment_ids' => [$enr1->id, $enr2->id],
                'retained_enrollment_ids' => [$enr3->id],
                'effective_date' => '2027-07-10',
                'notes' => 'Rapat kenaikan akhir tahun',
            ])
            ->assertRedirect();

        $batch = AcademicProgressionBatch::query()->firstOrFail();
        $this->assertSame(AcademicProgressionBatch::ACTION_PROMOTE, $batch->action_type);
        $this->assertSame(3, $batch->total_processed);
        $this->assertSame(2, $batch->promoted_count);
        $this->assertSame(1, $batch->retained_count);

        $this->assertSame(StudentEnrollment::STATUS_PROMOTED, $enr1->fresh()->status);
        $this->assertNull($enr1->fresh()->active_track_key);
        $this->assertSame(StudentEnrollment::STATUS_RETAINED, $enr3->fresh()->status);
        $this->assertNull($enr3->fresh()->active_track_key);

        $this->assertSame('MTs 8A', $student1->fresh()->current_class_label);
        $this->assertSame('MTs 7A (2027)', $student3->fresh()->current_class_label);
        $this->assertDatabaseHas('audit_logs', ['event' => 'progression.batch_promoted']);
    }

    public function test_admin_akademik_can_graduate_batch_and_unauthorized_user_gets_forbidden(): void
    {
        $admin = $this->createUserWithRole('admin-akademik');
        $teacherUser = $this->createUserWithRole('guru-ustaz');
        $yearSource = AcademicYear::query()->active()->firstOrFail();
        $mts = EducationUnit::query()->where('code', 'MTs')->firstOrFail();

        $source9A = Classroom::factory()->create([
            'academic_year_id' => $yearSource->id,
            'education_unit_id' => $mts->id,
            'name' => 'MTs 9A',
            'grade_level' => '9',
            'grade_order' => 9,
        ]);

        $student = Student::factory()->create(['education_unit_id' => $mts->id, 'full_name' => 'Alumni MTs', 'status' => 'aktif']);
        $enrollment = app(StudentPlacementService::class)->place($source9A, $student, [], $admin);

        $this->actingAs($teacherUser)->get('/academic/progression')->assertForbidden();
        $this->actingAs($teacherUser)->post('/academic/progression/graduate', [
            'source_classroom_id' => $source9A->id,
            'enrollment_ids' => [$enrollment->id],
        ])->assertForbidden();

        $this->actingAs($admin)
            ->post('/academic/progression/graduate', [
                'source_classroom_id' => $source9A->id,
                'enrollment_ids' => [$enrollment->id],
                'effective_date' => '2027-06-25',
                'notes' => 'Wisuda kelulusan angkatan 2027',
            ])
            ->assertRedirect();

        $this->assertSame(StudentEnrollment::STATUS_GRADUATED, $enrollment->fresh()->status);
        $this->assertNull($enrollment->fresh()->active_track_key);
        $this->assertSame('lulus', $student->fresh()->status);
        $this->assertNotNull($student->fresh()->status_changed_at);
        $this->assertNull($student->fresh()->current_class_label);
        $this->assertDatabaseHas('academic_progression_batches', [
            'action_type' => AcademicProgressionBatch::ACTION_GRADUATE,
            'graduated_count' => 1,
        ]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'progression.batch_graduated']);
    }

    private function createUserWithRole(string $roleSlug): User
    {
        $user = User::factory()->create([
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();
        $user->roles()->attach($role->id);

        return $user;
    }
}

<?php

namespace Tests\Feature\ManajemenAkademik;

use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\AcademicYear;
use App\Modules\ManajemenAkademik\Models\Curriculum;
use App\Modules\ManajemenAkademik\Models\Semester;
use App\Modules\ManajemenAkademik\Models\Subject;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\SystemSettingsAudit\Models\AuditLog;
use Database\Seeders\AcademicPermissionSeeder;
use Database\Seeders\EducationUnitSeeder;
use Database\Seeders\MasterDataPermissionSeeder;
use Database\Seeders\PondokSettingSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicCalendarAndCurriculumTest extends TestCase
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
        ]);
    }

    public function test_admin_akademik_can_manage_academic_years_and_semesters_with_single_active_guarantee(): void
    {
        $admin = $this->createUserWithRole('admin-akademik');

        $this->actingAs($admin)
            ->get('/academic/calendar')
            ->assertOk()
            ->assertSee('Kalender Akademik');

        $this->actingAs($admin)
            ->post('/academic/years', [
                'code' => '2026-2027',
                'name' => 'Tahun Ajaran 2026/2027',
                'start_date' => '2026-07-01',
                'end_date' => '2027-06-30',
                'notes' => 'Tahun pertama',
            ])
            ->assertRedirect();

        $year1 = AcademicYear::query()->where('code', '2026-2027')->firstOrFail();

        $this->actingAs($admin)
            ->post('/academic/years', [
                'code' => '2027-2028',
                'name' => 'Tahun Ajaran 2027/2028',
                'start_date' => '2027-07-01',
                'end_date' => '2028-06-30',
            ])
            ->assertRedirect();

        $year2 = AcademicYear::query()->where('code', '2027-2028')->firstOrFail();

        $this->actingAs($admin)
            ->post("/academic/years/{$year1->public_id}/activate")
            ->assertRedirect();

        $this->assertTrue($year1->fresh()->is_active);
        $this->assertFalse($year2->fresh()->is_active);

        $this->actingAs($admin)
            ->post('/academic/semesters', [
                'academic_year_id' => $year1->id,
                'code' => '2026-2027-1',
                'name' => 'Semester Ganjil 2026/2027',
                'term_order' => 1,
                'start_date' => '2026-07-10',
                'end_date' => '2026-12-20',
            ])
            ->assertRedirect();

        $semester = Semester::query()->where('code', '2026-2027-1')->firstOrFail();

        $this->actingAs($admin)
            ->post("/academic/semesters/{$semester->public_id}/activate")
            ->assertRedirect();

        $this->assertTrue($semester->fresh()->is_active);
        $this->assertSame(1, Semester::query()->where('is_active', true)->count());

        // Cannot delete year1 because it is active / has child semesters
        $this->actingAs($admin)
            ->delete("/academic/years/{$year1->public_id}")
            ->assertSessionHasErrors('academic_year');

        // Unused draft year2 can be deleted cleanly
        $this->actingAs($admin)
            ->delete("/academic/years/{$year2->public_id}")
            ->assertRedirect();
        $this->assertSoftDeleted('academic_years', ['id' => $year2->id]);

        // Stale update fails optimistic concurrency check
        $this->actingAs($admin)
            ->put("/academic/years/{$year1->public_id}", [
                'code' => '2026-2027',
                'name' => 'Tahun Ajaran Stale',
                'start_date' => '2026-07-01',
                'end_date' => '2027-06-30',
                'expected_updated_at' => '2020-01-01T00:00:00+00:00',
            ])
            ->assertSessionHasErrors('expected_updated_at');

        $this->assertDatabaseHas('audit_logs', ['event' => 'academic_year.activated']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'semester.activated']);
    }

    public function test_admin_akademik_can_manage_curricula_and_subjects_across_formal_and_diniyah(): void
    {
        $admin = $this->createUserWithRole('admin-akademik');
        $mts = EducationUnit::query()->where('code', 'MTs')->firstOrFail();
        $madin = EducationUnit::query()->where('code', 'MADIN')->firstOrFail();

        $this->actingAs($admin)
            ->post('/academic/curricula', [
                'education_unit_id' => $mts->id,
                'code' => 'KUR-MTS-TEST',
                'name' => 'Kurikulum MTs Test',
                'track' => 'formal',
                'effective_year' => 2026,
                'is_active' => true,
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post('/academic/curricula', [
                'education_unit_id' => $madin->id,
                'code' => 'KUR-MDN-TEST',
                'name' => 'Kurikulum Diniyah Test',
                'track' => 'diniyah',
                'effective_year' => 2026,
                'is_active' => true,
            ])
            ->assertRedirect();

        $formalCurriculum = Curriculum::query()->where('code', 'KUR-MTS-TEST')->firstOrFail();
        $diniyahCurriculum = Curriculum::query()->where('code', 'KUR-MDN-TEST')->firstOrFail();

        $this->actingAs($admin)
            ->post('/academic/subjects', [
                'curriculum_id' => $formalCurriculum->id,
                'code' => 'IPA-7',
                'name' => 'Ilmu Pengetahuan Alam',
                'category' => 'umum',
                'grade_level' => '7',
                'weekly_hours' => 4,
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post('/academic/subjects', [
                'curriculum_id' => $diniyahCurriculum->id,
                'code' => 'SRF-1',
                'name' => 'Shorof Kaelani',
                'category' => 'diniyah',
                'grade_level' => 'Ula 1',
                'weekly_hours' => 3,
            ])
            ->assertRedirect();

        $subject = Subject::query()->where('code', 'IPA-7')->firstOrFail();
        $this->assertSame($mts->id, $subject->education_unit_id);

        $this->actingAs($admin)
            ->post("/academic/subjects/{$subject->public_id}/toggle-status")
            ->assertRedirect();

        $this->assertFalse($subject->fresh()->is_active);
        $this->assertGreaterThan(0, AuditLog::query()->where('module', 'academic')->count());
    }

    public function test_viewer_can_read_calendar_and_curricula_but_cannot_mutate(): void
    {
        $teacherUser = $this->createUserWithRole('guru-ustaz');
        $mts = EducationUnit::query()->where('code', 'MTs')->firstOrFail();

        $this->actingAs($teacherUser)->get('/academic/calendar')->assertOk();
        $this->actingAs($teacherUser)->get('/academic/curricula')->assertOk();

        $this->actingAs($teacherUser)
            ->post('/academic/years', [
                'code' => '2028-2029',
                'name' => 'Tahun Ajaran Unauthorized',
                'start_date' => '2028-07-01',
                'end_date' => '2029-06-30',
            ])
            ->assertForbidden();

        $this->actingAs($teacherUser)
            ->post('/academic/curricula', [
                'education_unit_id' => $mts->id,
                'code' => 'KUR-FORBID',
                'name' => 'Forbidden',
                'track' => 'formal',
                'effective_year' => 2026,
            ])
            ->assertForbidden();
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

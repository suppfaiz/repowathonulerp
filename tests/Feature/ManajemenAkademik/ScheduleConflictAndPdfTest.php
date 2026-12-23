<?php

namespace Tests\Feature\ManajemenAkademik;

use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\AcademicYear;
use App\Modules\ManajemenAkademik\Models\Classroom;
use App\Modules\ManajemenAkademik\Models\ScheduleSlot;
use App\Modules\ManajemenAkademik\Models\Semester;
use App\Modules\ManajemenAkademik\Models\Subject;
use App\Modules\ManajemenAkademik\Models\TeachingAssignment;
use App\Modules\ManajemenAkademik\Services\StudentPlacementService;
use App\Modules\MasterDataPegawai\Models\StaffMember;
use App\Modules\MasterDataPegawai\Models\Teacher;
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

class ScheduleConflictAndPdfTest extends TestCase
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

    public function test_admin_akademik_can_create_detect_conflict_update_delete_and_export_timetable_pdf(): void
    {
        $admin = $this->createUserWithRole('admin-akademik');
        $year = AcademicYear::query()->active()->firstOrFail();
        $semester = Semester::query()->active()->firstOrFail();
        $mts = EducationUnit::query()->where('code', 'MTs')->firstOrFail();
        $subject = Subject::query()->where('education_unit_id', $mts->id)->firstOrFail();

        $staff = StaffMember::factory()->create([
            'full_name' => 'Ust. Hasan Basri',
            'personnel_category' => 'guru_ustaz',
            'employment_status' => 'tetap',
        ]);
        $teacher = Teacher::query()->create(['staff_member_id' => $staff->id]);

        $room7A = Classroom::factory()->create(['academic_year_id' => $year->id, 'education_unit_id' => $mts->id, 'name' => 'MTs 7A']);
        $room7B = Classroom::factory()->create(['academic_year_id' => $year->id, 'education_unit_id' => $mts->id, 'name' => 'MTs 7B']);

        $taA = TeachingAssignment::query()->create([
            'academic_year_id' => $year->id,
            'semester_id' => $semester->id,
            'classroom_id' => $room7A->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'weekly_hours' => 2,
        ]);
        $taB = TeachingAssignment::query()->create([
            'academic_year_id' => $year->id,
            'semester_id' => $semester->id,
            'classroom_id' => $room7B->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'weekly_hours' => 2,
        ]);

        $this->actingAs($admin)
            ->post('/academic/schedules', [
                'teaching_assignment_id' => $taA->id,
                'day_of_week' => 2,
                'start_time' => '07:00',
                'end_time' => '08:30',
                'room_label' => 'R.01',
            ])
            ->assertRedirect();

        $slot = ScheduleSlot::query()->firstOrFail();

        // Conflict on overlapping teacher schedule
        $this->actingAs($admin)
            ->post('/academic/schedules', [
                'teaching_assignment_id' => $taB->id,
                'day_of_week' => 2,
                'start_time' => '08:00',
                'end_time' => '09:30',
            ])
            ->assertSessionHasErrors('start_time');

        // Valid adjacent slot succeeds
        $this->actingAs($admin)
            ->post('/academic/schedules', [
                'teaching_assignment_id' => $taB->id,
                'day_of_week' => 2,
                'start_time' => '08:30',
                'end_time' => '10:00',
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->get("/academic/schedules?classroom_id={$room7A->id}&semester_id={$semester->id}")
            ->assertOk()
            ->assertSee($subject->name)
            ->assertSee('Ust. Hasan Basri');

        $pdfResponse = $this->actingAs($admin)
            ->get("/academic/schedules/pdf?classroom_id={$room7A->id}&semester_id={$semester->id}");

        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());

        // Stale update fails
        $this->actingAs($admin)
            ->put("/academic/schedules/{$slot->public_id}", [
                'day_of_week' => 2,
                'start_time' => '07:00',
                'end_time' => '08:15',
                'expected_updated_at' => '2020-01-01T00:00:00+00:00',
            ])
            ->assertSessionHasErrors('expected_updated_at');

        $this->actingAs($admin)
            ->delete("/academic/schedules/{$slot->public_id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('schedule_slots', ['id' => $slot->id]);
    }

    public function test_santri_can_view_own_schedule_and_export_own_pdf_but_not_unrelated_classroom(): void
    {
        $admin = $this->createUserWithRole('admin-akademik');
        $santriUser = $this->createUserWithRole('santri');
        $year = AcademicYear::query()->active()->firstOrFail();
        $semester = Semester::query()->active()->firstOrFail();
        $mts = EducationUnit::query()->where('code', 'MTs')->firstOrFail();
        $subject = Subject::query()->where('education_unit_id', $mts->id)->firstOrFail();

        $staff = StaffMember::factory()->create(['personnel_category' => 'guru_ustaz', 'employment_status' => 'tetap']);
        $teacher = Teacher::query()->create(['staff_member_id' => $staff->id]);

        $ownRoom = Classroom::factory()->create(['academic_year_id' => $year->id, 'education_unit_id' => $mts->id, 'name' => '7A Sendiri']);
        $otherRoom = Classroom::factory()->create(['academic_year_id' => $year->id, 'education_unit_id' => $mts->id, 'name' => '7B Lain']);

        $student = Student::factory()->create(['user_id' => $santriUser->id, 'education_unit_id' => $mts->id, 'status' => 'aktif']);
        app(StudentPlacementService::class)->place($ownRoom, $student, [], $admin);

        $taOwn = TeachingAssignment::query()->create([
            'academic_year_id' => $year->id,
            'semester_id' => $semester->id,
            'classroom_id' => $ownRoom->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'weekly_hours' => 2,
        ]);
        $this->actingAs($admin)->post('/academic/schedules', [
            'teaching_assignment_id' => $taOwn->id,
            'day_of_week' => 1,
            'start_time' => '07:00',
            'end_time' => '08:00',
        ]);

        $this->actingAs($santriUser)
            ->get('/academic/my')
            ->assertOk()
            ->assertSee($subject->name);

        $this->actingAs($santriUser)
            ->get("/academic/schedules/pdf?classroom_id={$ownRoom->id}&semester_id={$semester->id}")
            ->assertOk();

        $this->actingAs($santriUser)
            ->get("/academic/schedules/pdf?classroom_id={$otherRoom->id}&semester_id={$semester->id}")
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

<?php

namespace Tests\Feature\ManajemenAkademik;

use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Livewire\ClassroomDirectory;
use App\Modules\ManajemenAkademik\Models\AcademicYear;
use App\Modules\ManajemenAkademik\Models\Classroom;
use App\Modules\ManajemenAkademik\Models\Curriculum;
use App\Modules\ManajemenAkademik\Models\Semester;
use App\Modules\ManajemenAkademik\Models\Subject;
use App\Modules\ManajemenAkademik\Models\TeachingAssignment;
use App\Modules\MasterDataPegawai\Models\StaffMember;
use App\Modules\MasterDataPegawai\Models\Teacher;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use Database\Seeders\AcademicBaselineSeeder;
use Database\Seeders\AcademicPermissionSeeder;
use Database\Seeders\EducationUnitSeeder;
use Database\Seeders\MasterDataPermissionSeeder;
use Database\Seeders\PondokSettingSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ClassroomAndTeacherAssignmentTest extends TestCase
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

    public function test_admin_akademik_can_create_update_classroom_and_manage_teaching_assignments(): void
    {
        $admin = $this->createUserWithRole('admin-akademik');
        $year = AcademicYear::query()->active()->firstOrFail();
        $semester = Semester::query()->active()->firstOrFail();
        $mts = EducationUnit::query()->where('code', 'MTs')->firstOrFail();
        $subject = Subject::query()->where('education_unit_id', $mts->id)->firstOrFail();

        $activeTeacher = $this->createTeacher('guru_ustaz', 'tetap', 'Ust. Abdullah');

        $this->actingAs($admin)
            ->get('/academic/classrooms/create')
            ->assertOk();

        $this->actingAs($admin)
            ->post('/academic/classrooms', [
                'academic_year_id' => $year->id,
                'education_unit_id' => $mts->id,
                'homeroom_teacher_id' => $activeTeacher->id,
                'code' => '7A-MTS',
                'name' => 'Kelas 7A Putra',
                'grade_level' => '7',
                'grade_order' => 7,
                'room_name' => 'Ruang Abu Bakar',
                'gender_policy' => 'putra',
                'capacity' => 32,
                'is_active' => true,
            ])
            ->assertRedirect();

        $classroom = Classroom::query()->where('code', '7A-MTS')->firstOrFail();

        $this->actingAs($admin)
            ->get("/academic/classrooms/{$classroom->public_id}")
            ->assertOk()
            ->assertSee('Kelas 7A Putra')
            ->assertSee('Ust. Abdullah');

        // Stale update check
        $this->actingAs($admin)
            ->put("/academic/classrooms/{$classroom->public_id}", [
                'homeroom_teacher_id' => $activeTeacher->id,
                'code' => '7A-MTS',
                'name' => 'Kelas 7A Stale',
                'grade_level' => '7',
                'grade_order' => 7,
                'gender_policy' => 'putra',
                'capacity' => 30,
                'expected_updated_at' => '2020-01-01T00:00:00+00:00',
            ])
            ->assertSessionHasErrors('expected_updated_at');

        // Assign teaching assignment
        $this->actingAs($admin)
            ->post('/academic/teaching-assignments', [
                'semester_id' => $semester->id,
                'classroom_id' => $classroom->id,
                'subject_id' => $subject->id,
                'teacher_id' => $activeTeacher->id,
                'weekly_hours' => 4,
            ])
            ->assertRedirect();

        $assignment = TeachingAssignment::query()->firstOrFail();

        // Duplicate assignment rejected gracefully
        $this->actingAs($admin)
            ->post('/academic/teaching-assignments', [
                'semester_id' => $semester->id,
                'classroom_id' => $classroom->id,
                'subject_id' => $subject->id,
                'teacher_id' => $activeTeacher->id,
                'weekly_hours' => 4,
            ])
            ->assertSessionHasErrors('teacher_id');

        // Remove assignment
        $this->actingAs($admin)
            ->delete("/academic/teaching-assignments/{$assignment->public_id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('teaching_assignments', ['id' => $assignment->id]);

        Livewire::actingAs($admin)
            ->test(ClassroomDirectory::class)
            ->set('search', '7A Putra')
            ->assertSee('7A-MTS');
    }

    public function test_nonaktif_teacher_and_pegawai_tendik_are_rejected_as_homeroom_or_subject_teacher(): void
    {
        $admin = $this->createUserWithRole('admin-akademik');
        $year = AcademicYear::query()->active()->firstOrFail();
        $semester = Semester::query()->active()->firstOrFail();
        $mts = EducationUnit::query()->where('code', 'MTs')->firstOrFail();
        $madin = EducationUnit::query()->where('code', 'MADIN')->firstOrFail();
        $mtsSubject = Subject::query()->where('education_unit_id', $mts->id)->firstOrFail();
        $madinCurriculum = Curriculum::query()->where('education_unit_id', $madin->id)->firstOrFail();
        $madinSubject = Subject::query()->where('curriculum_id', $madinCurriculum->id)->firstOrFail();

        $inactiveTeacher = $this->createTeacher('guru_ustaz', 'nonaktif', 'Ust. Nonaktif');
        $tendikTeacher = $this->createTeacher('pegawai_tendik', 'tetap', 'Pegawai TU');
        $validTeacher = $this->createTeacher('guru_dan_pegawai', 'tetap', 'Ust. Aktif');

        $this->actingAs($admin)
            ->post('/academic/classrooms', [
                'academic_year_id' => $year->id,
                'education_unit_id' => $mts->id,
                'homeroom_teacher_id' => $inactiveTeacher->id,
                'code' => '7B-MTS',
                'name' => 'Kelas 7B',
                'grade_level' => '7',
                'grade_order' => 7,
                'gender_policy' => 'campur',
                'capacity' => 30,
            ])
            ->assertSessionHasErrors('homeroom_teacher_id');

        $this->actingAs($admin)
            ->post('/academic/classrooms', [
                'academic_year_id' => $year->id,
                'education_unit_id' => $mts->id,
                'homeroom_teacher_id' => $tendikTeacher->id,
                'code' => '7C-MTS',
                'name' => 'Kelas 7C',
                'grade_level' => '7',
                'grade_order' => 7,
                'gender_policy' => 'campur',
                'capacity' => 30,
            ])
            ->assertSessionHasErrors('homeroom_teacher_id');

        $classroom = Classroom::factory()->create([
            'academic_year_id' => $year->id,
            'education_unit_id' => $mts->id,
            'homeroom_teacher_id' => $validTeacher->id,
        ]);

        // Inactive teacher cannot receive teaching assignment
        $this->actingAs($admin)
            ->post('/academic/teaching-assignments', [
                'semester_id' => $semester->id,
                'classroom_id' => $classroom->id,
                'subject_id' => $mtsSubject->id,
                'teacher_id' => $inactiveTeacher->id,
                'weekly_hours' => 2,
            ])
            ->assertSessionHasErrors('teacher_id');

        // Cross-unit subject (MADIN subject on MTs classroom) is rejected
        $this->actingAs($admin)
            ->post('/academic/teaching-assignments', [
                'semester_id' => $semester->id,
                'classroom_id' => $classroom->id,
                'subject_id' => $madinSubject->id,
                'teacher_id' => $validTeacher->id,
                'weekly_hours' => 2,
            ])
            ->assertSessionHasErrors('subject_id');
    }

    private function createTeacher(string $category, string $employmentStatus, string $name): Teacher
    {
        $staff = StaffMember::factory()->create([
            'full_name' => $name,
            'personnel_category' => $category,
            'employment_status' => $employmentStatus,
        ]);

        return Teacher::query()->create([
            'staff_member_id' => $staff->id,
            'is_tahfidz_mentor' => false,
        ]);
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

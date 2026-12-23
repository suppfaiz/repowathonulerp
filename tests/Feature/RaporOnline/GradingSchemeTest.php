<?php

namespace Tests\Feature\RaporOnline;

use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\AcademicYear;
use App\Modules\ManajemenAkademik\Models\Classroom;
use App\Modules\ManajemenAkademik\Models\Curriculum;
use App\Modules\ManajemenAkademik\Models\Semester;
use App\Modules\ManajemenAkademik\Models\StudentEnrollment;
use App\Modules\ManajemenAkademik\Models\Subject;
use App\Modules\ManajemenAkademik\Models\TeachingAssignment;
use App\Modules\MasterDataPegawai\Models\StaffMember;
use App\Modules\MasterDataPegawai\Models\Teacher;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\RaporOnline\Models\GradingScheme;
use App\Modules\RaporOnline\Models\ReportCard;
use App\Modules\RaporOnline\Models\SubjectScore;
use Database\Seeders\AcademicPermissionSeeder;
use Database\Seeders\ReportCardPermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GradingSchemeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(AcademicPermissionSeeder::class);
        $this->seed(ReportCardPermissionSeeder::class);
    }

    private function createUserWithRole(string $roleSlug): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();
        $user->roles()->attach($role->id);

        return $user;
    }

    private function validPredicatesPayload(): array
    {
        return [
            ['letter' => 'A', 'min_score' => 90, 'max_score' => 100, 'description' => 'Sangat Baik'],
            ['letter' => 'B', 'min_score' => 80, 'max_score' => 89.99, 'description' => 'Baik'],
            ['letter' => 'C', 'min_score' => 70, 'max_score' => 79.99, 'description' => 'Cukup'],
            ['letter' => 'D', 'min_score' => 0, 'max_score' => 69.99, 'description' => 'Perlu Bimbingan'],
        ];
    }

    public function test_non_authorized_roles_cannot_manage_grading_schemes(): void
    {
        $unit = EducationUnit::factory()->create();
        $teacher = $this->createUserWithRole('guru-ustaz');
        $guardian = $this->createUserWithRole('wali-santri');

        $this->actingAs($teacher)->get(route('report-cards.schemes.index'))->assertOk();
        $this->actingAs($guardian)->get(route('report-cards.schemes.index'))->assertForbidden();

        $this->actingAs($teacher)
            ->post(route('report-cards.schemes.store'), [
                'education_unit_id' => $unit->id,
                'code' => 'GS-FORBID',
                'name' => 'Forbidden Scheme',
                'passing_score' => 75,
                'components' => [['code' => 'PAS', 'name' => 'PAS', 'weight_percent' => 100]],
                'predicates' => $this->validPredicatesPayload(),
            ])
            ->assertForbidden();
    }

    public function test_admin_akademik_can_create_update_and_activate_100_percent_scheme(): void
    {
        $unit = EducationUnit::factory()->create(['code' => 'MTs']);
        $admin = $this->createUserWithRole('admin-akademik');

        $this->actingAs($admin)
            ->post(route('report-cards.schemes.store'), [
                'education_unit_id' => $unit->id,
                'code' => 'MTS-REG',
                'name' => 'Skema MTs Reguler',
                'track' => 'formal',
                'passing_score' => 75,
                'components' => [
                    ['code' => 'TGS', 'name' => 'Tugas', 'weight_percent' => 30],
                    ['code' => 'PTS', 'name' => 'PTS', 'weight_percent' => 30],
                    ['code' => 'PAS', 'name' => 'PAS', 'weight_percent' => 40],
                ],
                'predicates' => $this->validPredicatesPayload(),
            ])
            ->assertRedirect(route('report-cards.schemes.index'));

        $scheme = GradingScheme::query()->where('code', 'MTS-REG')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('report-cards.schemes.activate', $scheme))
            ->assertRedirect(route('report-cards.schemes.index'));

        $this->assertTrue($scheme->fresh()->is_active);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'grading_scheme.activated',
            'module' => 'report-cards',
            'auditable_id' => (string) $scheme->id,
        ]);
    }

    public function test_activating_scheme_with_invalid_weight_sum_fails_and_redirects_with_errors(): void
    {
        $unit = EducationUnit::factory()->create();
        $admin = $this->createUserWithRole('admin-akademik');

        $this->actingAs($admin)
            ->post(route('report-cards.schemes.store'), [
                'education_unit_id' => $unit->id,
                'code' => 'BAD-90',
                'name' => 'Skema 90 Persen',
                'passing_score' => 75,
                'components' => [
                    ['code' => 'TGS', 'name' => 'Tugas', 'weight_percent' => 40],
                    ['code' => 'PAS', 'name' => 'PAS', 'weight_percent' => 50],
                ],
                'predicates' => $this->validPredicatesPayload(),
            ])
            ->assertRedirect(route('report-cards.schemes.index'));

        $scheme = GradingScheme::query()->where('code', 'BAD-90')->firstOrFail();

        $this->actingAs($admin)
            ->from(route('report-cards.schemes.index'))
            ->post(route('report-cards.schemes.activate', $scheme))
            ->assertSessionHasErrors('components');

        $this->assertFalse($scheme->fresh()->is_active);
    }

    public function test_optimistic_concurrency_and_finalized_scheme_guard_are_enforced(): void
    {
        $unit = EducationUnit::factory()->create();
        $admin = $this->createUserWithRole('admin-akademik');

        $this->actingAs($admin)->post(route('report-cards.schemes.store'), [
            'education_unit_id' => $unit->id,
            'code' => 'LOCK-GS',
            'name' => 'Skema Terpakai Final',
            'passing_score' => 75,
            'components' => [
                ['code' => 'TGS', 'name' => 'Tugas', 'weight_percent' => 50],
                ['code' => 'PAS', 'name' => 'PAS', 'weight_percent' => 50],
            ],
            'predicates' => $this->validPredicatesPayload(),
        ]);

        $scheme = GradingScheme::query()->where('code', 'LOCK-GS')->firstOrFail();
        $staleTimestamp = $scheme->updated_at->subMinute()->toIso8601String();

        // Optimistic concurrency rejection
        $this->actingAs($admin)
            ->from(route('report-cards.schemes.index'))
            ->put(route('report-cards.schemes.update', $scheme), [
                'education_unit_id' => $unit->id,
                'code' => 'LOCK-GS',
                'name' => 'Updated Name',
                'passing_score' => 75,
                'expected_updated_at' => $staleTimestamp,
                'components' => [
                    ['code' => 'TGS', 'name' => 'Tugas', 'weight_percent' => 50],
                    ['code' => 'PAS', 'name' => 'PAS', 'weight_percent' => 50],
                ],
                'predicates' => $this->validPredicatesPayload(),
            ])
            ->assertSessionHasErrors('expected_updated_at');

        // Simulate finalized report card referencing this scheme
        $year = AcademicYear::create([
            'code' => '2026-2027',
            'name' => 'TA 2026/2027',
            'start_date' => '2026-07-01',
            'end_date' => '2027-06-30',
            'is_active' => true,
        ]);
        $semester = Semester::create([
            'academic_year_id' => $year->id,
            'code' => 'GANJIL',
            'name' => 'Semester Ganjil',
            'term_order' => 1,
            'start_date' => '2026-07-01',
            'end_date' => '2026-12-31',
            'is_active' => true,
        ]);
        $curriculum = Curriculum::create([
            'education_unit_id' => $unit->id,
            'code' => 'KUR-1',
            'name' => 'Kurikulum MTs',
            'track' => 'formal',
            'effective_year' => 2026,
            'is_active' => true,
        ]);
        $subject = Subject::create([
            'curriculum_id' => $curriculum->id,
            'education_unit_id' => $unit->id,
            'code' => 'FIQ-7',
            'name' => 'Fikih',
            'category' => 'diniyah',
            'is_active' => true,
        ]);
        $staff = StaffMember::factory()->create();
        $teacher = Teacher::create([
            'staff_member_id' => $staff->id,
            'primary_education_unit_id' => $unit->id,
            'is_tahfidz_mentor' => false,
        ]);
        $classroom = Classroom::create([
            'academic_year_id' => $year->id,
            'education_unit_id' => $unit->id,
            'code' => '7A',
            'name' => 'Kelas 7A',
            'grade_level' => '7',
            'grade_order' => 7,
            'is_active' => true,
        ]);
        $assignment = TeachingAssignment::create([
            'academic_year_id' => $year->id,
            'semester_id' => $semester->id,
            'classroom_id' => $classroom->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'is_active' => true,
        ]);
        $student = Student::factory()->create(['education_unit_id' => $unit->id]);
        $enrollment = StudentEnrollment::create([
            'student_id' => $student->id,
            'academic_year_id' => $year->id,
            'education_unit_id' => $unit->id,
            'classroom_id' => $classroom->id,
            'status' => StudentEnrollment::STATUS_ACTIVE,
            'active_track_key' => StudentEnrollment::makeActiveTrackKey($student->id, $year->id, $unit->id),
            'started_at' => '2026-07-01',
        ]);
        $reportCard = ReportCard::create([
            'student_id' => $student->id,
            'student_enrollment_id' => $enrollment->id,
            'academic_year_id' => $year->id,
            'semester_id' => $semester->id,
            'education_unit_id' => $unit->id,
            'classroom_id' => $classroom->id,
            'grading_scheme_id' => $scheme->id,
            'status' => ReportCard::STATUS_FINALIZED,
        ]);
        SubjectScore::create([
            'report_card_id' => $reportCard->id,
            'teaching_assignment_id' => $assignment->id,
            'student_enrollment_id' => $enrollment->id,
            'student_id' => $student->id,
            'semester_id' => $semester->id,
            'classroom_id' => $classroom->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'grading_scheme_id' => $scheme->id,
            'final_score' => 88.00,
        ]);

        // Destructive component modification blocked once referenced by finalized report card
        $this->actingAs($admin)
            ->from(route('report-cards.schemes.index'))
            ->put(route('report-cards.schemes.update', $scheme), [
                'education_unit_id' => $unit->id,
                'code' => 'LOCK-GS',
                'name' => 'Skema Terpakai Final',
                'passing_score' => 75,
                'components' => [
                    ['code' => 'TGS', 'name' => 'Tugas', 'weight_percent' => 30],
                    ['code' => 'PAS', 'name' => 'PAS', 'weight_percent' => 70],
                ],
                'predicates' => $this->validPredicatesPayload(),
            ])
            ->assertSessionHasErrors('components');
    }
}

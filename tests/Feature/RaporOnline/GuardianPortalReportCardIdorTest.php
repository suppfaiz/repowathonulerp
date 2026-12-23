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
use App\Modules\MasterDataSantri\Models\Guardian;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\RaporOnline\Models\GradingScheme;
use App\Modules\RaporOnline\Models\ReportCard;
use App\Modules\RaporOnline\Services\GradeEntryService;
use App\Modules\RaporOnline\Services\ReportCardWorkflowService;
use Database\Seeders\AcademicPermissionSeeder;
use Database\Seeders\PondokSettingSeeder;
use Database\Seeders\ReportCardPermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuardianPortalReportCardIdorTest extends TestCase
{
    use RefreshDatabase;

    private User $guardianUser;

    private User $student1User;

    private Student $child1Published;

    private Student $child2FinalizedOnly;

    private Student $otherChildPublished;

    private ReportCard $cardChild1Published;

    private ReportCard $cardChild2Finalized;

    private ReportCard $cardOtherChildPublished;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(AcademicPermissionSeeder::class);
        $this->seed(ReportCardPermissionSeeder::class);
        $this->seed(PondokSettingSeeder::class);

        $unit = EducationUnit::factory()->create(['code' => 'MTs']);
        $scheme = GradingScheme::create([
            'education_unit_id' => $unit->id,
            'code' => 'PORTAL-GS',
            'name' => 'Skema Portal',
            'passing_score' => 75.00,
            'is_active' => true,
        ]);
        $pas = $scheme->components()->create(['code' => 'PAS', 'name' => 'PAS', 'weight_percent' => 100, 'sort_order' => 1]);
        $scheme->predicates()->createMany([
            ['letter' => 'A', 'min_score' => 90, 'max_score' => 100, 'description' => 'Sangat Baik', 'sort_order' => 1],
            ['letter' => 'B', 'min_score' => 0, 'max_score' => 89.99, 'description' => 'Baik', 'sort_order' => 2],
        ]);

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
            'code' => 'K-P',
            'name' => 'Kurikulum',
            'track' => 'formal',
            'effective_year' => 2026,
            'is_active' => true,
        ]);
        $subject = Subject::create([
            'curriculum_id' => $curriculum->id,
            'education_unit_id' => $unit->id,
            'code' => 'AQD',
            'name' => 'Akidah Akhlak',
            'category' => 'diniyah',
            'is_active' => true,
        ]);

        $adminRole = Role::query()->where('slug', 'admin-akademik')->firstOrFail();
        $admin = User::factory()->create(['is_active' => true]);
        $admin->roles()->attach($adminRole->id);
        $staff = StaffMember::factory()->create(['user_id' => $admin->id]);
        $teacher = Teacher::create(['staff_member_id' => $staff->id, 'primary_education_unit_id' => $unit->id, 'is_tahfidz_mentor' => false]);

        $classroom = Classroom::create([
            'academic_year_id' => $year->id,
            'education_unit_id' => $unit->id,
            'homeroom_teacher_id' => $teacher->id,
            'code' => '8A',
            'name' => 'Kelas 8A',
            'grade_level' => '8',
            'grade_order' => 8,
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

        $waliRole = Role::query()->where('slug', 'wali-santri')->firstOrFail();
        $santriRole = Role::query()->where('slug', 'santri')->firstOrFail();

        $this->guardianUser = User::factory()->create(['is_active' => true]);
        $this->guardianUser->roles()->attach($waliRole->id);
        $guardian = Guardian::factory()->create(['user_id' => $this->guardianUser->id]);

        $this->student1User = User::factory()->create(['is_active' => true]);
        $this->student1User->roles()->attach($santriRole->id);

        $this->child1Published = Student::factory()->create([
            'user_id' => $this->student1User->id,
            'education_unit_id' => $unit->id,
            'full_name' => 'Anak Pertama Terbit',
        ]);
        $this->child2FinalizedOnly = Student::factory()->create([
            'education_unit_id' => $unit->id,
            'full_name' => 'Anak Kedua Belum Terbit',
        ]);
        $this->otherChildPublished = Student::factory()->create([
            'education_unit_id' => $unit->id,
            'full_name' => 'Anak Orang Lain',
        ]);

        $guardian->students()->attach([
            $this->child1Published->id => ['relationship_type' => 'ayah', 'is_primary_contact' => true],
            $this->child2FinalizedOnly->id => ['relationship_type' => 'ayah', 'is_primary_contact' => false],
        ]);

        $gradeService = app(GradeEntryService::class);
        $workflowService = app(ReportCardWorkflowService::class);

        $buildCard = function (Student $student, bool $publish) use ($year, $unit, $classroom, $assignment, $pas, $admin, $gradeService, $workflowService): ReportCard {
            $enrollment = StudentEnrollment::create([
                'student_id' => $student->id,
                'academic_year_id' => $year->id,
                'education_unit_id' => $unit->id,
                'classroom_id' => $classroom->id,
                'status' => StudentEnrollment::STATUS_ACTIVE,
                'active_track_key' => StudentEnrollment::makeActiveTrackKey($student->id, $year->id, $unit->id),
                'started_at' => '2026-07-01',
            ]);
            $gradeService->saveAssignmentScores($assignment, [['student_enrollment_id' => $enrollment->id, 'scores' => [$pas->id => 91]]], $admin, true);
            $card = ReportCard::query()->where('student_enrollment_id', $enrollment->id)->firstOrFail();
            $card = $workflowService->verify($card, $admin);
            $card = $workflowService->approve($card, $admin);
            $card = $workflowService->finalize($card, $admin);

            return $publish ? $workflowService->publish($card, $admin) : $card;
        };

        $this->cardChild1Published = $buildCard($this->child1Published, true);
        $this->cardChild2Finalized = $buildCard($this->child2FinalizedOnly, false);
        $this->cardOtherChildPublished = $buildCard($this->otherChildPublished, true);
    }

    public function test_guardian_sees_multi_child_switcher_and_strictly_published_cards_only(): void
    {
        // Child 1 is published -> rendered & PDF downloadable
        $this->actingAs($this->guardianUser)
            ->get(route('report-cards.my', ['student' => $this->child1Published->public_id]))
            ->assertOk()
            ->assertSee('Anak Pertama Terbit')
            ->assertSee('Anak Kedua Belum Terbit') // appears in switcher tabs
            ->assertSee('Akidah Akhlak')
            ->assertSee('91.00')
            ->assertDontSee('Anak Orang Lain');

        $pdfResponse = $this->actingAs($this->guardianUser)
            ->get(route('report-cards.pdf', $this->cardChild1Published))
            ->assertOk();
        $this->assertStringStartsWith('%PDF-', (string) $pdfResponse->getContent());

        // Switching to Child 2 (only finalized, NOT published) shows empty state without scores
        $this->actingAs($this->guardianUser)
            ->get(route('report-cards.my', ['student' => $this->child2FinalizedOnly->public_id]))
            ->assertOk()
            ->assertSee('Belum Ada Rapor Terpublikasi')
            ->assertDontSee('Akidah Akhlak');
    }

    public function test_portal_idor_attempts_on_unpublished_or_unlinked_report_cards_and_admin_routes_return_403(): void
    {
        // Guardian accessing Child 2's unpublished report card directly or downloading its PDF
        $this->actingAs($this->guardianUser)->get(route('report-cards.show', $this->cardChild2Finalized))->assertForbidden();
        $this->actingAs($this->guardianUser)->get(route('report-cards.pdf', $this->cardChild2Finalized))->assertForbidden();

        // Guardian accessing unrelated student's published report card or guessing ?student=
        $this->actingAs($this->guardianUser)->get(route('report-cards.show', $this->cardOtherChildPublished))->assertForbidden();
        $this->actingAs($this->guardianUser)->get(route('report-cards.pdf', $this->cardOtherChildPublished))->assertForbidden();
        $this->actingAs($this->guardianUser)->get(route('report-cards.my', ['student' => $this->otherChildPublished->public_id]))->assertForbidden();

        // Student self-scoped checks & admin grading/batch blocking
        $this->actingAs($this->student1User)->get(route('report-cards.my'))->assertOk()->assertSee('Akidah Akhlak');
        $this->actingAs($this->student1User)->get(route('report-cards.pdf', $this->cardChild1Published))->assertOk();
        $this->actingAs($this->student1User)->get(route('report-cards.pdf', $this->cardOtherChildPublished))->assertForbidden();

        $this->actingAs($this->guardianUser)->get(route('report-cards.grading.index'))->assertForbidden();
        $this->actingAs($this->guardianUser)->get(route('report-cards.batches.index'))->assertForbidden();
        $this->actingAs($this->student1User)->get(route('report-cards.schemes.index'))->assertForbidden();
    }
}

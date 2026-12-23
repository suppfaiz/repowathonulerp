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
use App\Modules\RaporOnline\Models\AssessmentComponent;
use App\Modules\RaporOnline\Models\GradingScheme;
use App\Modules\RaporOnline\Models\ReportCard;
use App\Modules\RaporOnline\Models\SubjectScore;
use App\Modules\RaporOnline\Services\GradeEntryService;
use Database\Seeders\AcademicPermissionSeeder;
use Database\Seeders\ReportCardPermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportCardWorkflowAndRevisionTest extends TestCase
{
    use RefreshDatabase;

    private User $wali7AUser;

    private User $wali7BUser;

    private User $kepalaUser;

    private User $guruUser;

    private Classroom $class7A;

    private Classroom $class7B;

    private Semester $semester;

    private TeachingAssignment $assignment7A;

    private StudentEnrollment $enrollment7A;

    private ReportCard $card7B;

    private AssessmentComponent $pasComponent;

    private AssessmentComponent $tgsComponent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(AcademicPermissionSeeder::class);
        $this->seed(ReportCardPermissionSeeder::class);

        $unit = EducationUnit::factory()->create(['code' => 'MTs']);

        $scheme = GradingScheme::create([
            'education_unit_id' => $unit->id,
            'code' => 'MTS-WF',
            'name' => 'Skema Workflow',
            'passing_score' => 75.00,
            'is_active' => true,
        ]);
        $this->tgsComponent = $scheme->components()->create(['code' => 'TGS', 'name' => 'Tugas', 'weight_percent' => 40, 'sort_order' => 1]);
        $this->pasComponent = $scheme->components()->create(['code' => 'PAS', 'name' => 'PAS', 'weight_percent' => 60, 'sort_order' => 2]);
        $scheme->predicates()->createMany([
            ['letter' => 'A', 'min_score' => 90, 'max_score' => 100, 'description' => 'Sangat Baik', 'sort_order' => 1],
            ['letter' => 'B', 'min_score' => 80, 'max_score' => 89.99, 'description' => 'Baik', 'sort_order' => 2],
            ['letter' => 'C', 'min_score' => 70, 'max_score' => 79.99, 'description' => 'Cukup', 'sort_order' => 3],
            ['letter' => 'D', 'min_score' => 0, 'max_score' => 69.99, 'description' => 'Perlu Bimbingan', 'sort_order' => 4],
        ]);

        $year = AcademicYear::create([
            'code' => '2026-2027',
            'name' => 'TA 2026/2027',
            'start_date' => '2026-07-01',
            'end_date' => '2027-06-30',
            'is_active' => true,
        ]);
        $this->semester = Semester::create([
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
            'code' => 'KUR-WF',
            'name' => 'Kurikulum MTs',
            'track' => 'formal',
            'effective_year' => 2026,
            'is_active' => true,
        ]);
        $subject = Subject::create([
            'curriculum_id' => $curriculum->id,
            'education_unit_id' => $unit->id,
            'code' => 'FIQ-WF',
            'name' => 'Fikih',
            'category' => 'diniyah',
            'is_active' => true,
        ]);

        $waliRole = Role::query()->where('slug', 'wali-kelas')->firstOrFail();
        $kepalaRole = Role::query()->where('slug', 'kepala-sekolah')->firstOrFail();
        $guruRole = Role::query()->where('slug', 'guru-ustaz')->firstOrFail();

        $this->wali7AUser = User::factory()->create(['is_active' => true]);
        $this->wali7AUser->roles()->attach($waliRole->id);
        $staffWali7A = StaffMember::factory()->create(['user_id' => $this->wali7AUser->id, 'full_name' => 'Wali 7A']);
        $teacherWali7A = Teacher::create(['staff_member_id' => $staffWali7A->id, 'primary_education_unit_id' => $unit->id, 'is_tahfidz_mentor' => false]);

        $this->wali7BUser = User::factory()->create(['is_active' => true]);
        $this->wali7BUser->roles()->attach($waliRole->id);
        $staffWali7B = StaffMember::factory()->create(['user_id' => $this->wali7BUser->id, 'full_name' => 'Wali 7B']);
        $teacherWali7B = Teacher::create(['staff_member_id' => $staffWali7B->id, 'primary_education_unit_id' => $unit->id, 'is_tahfidz_mentor' => false]);

        $this->guruUser = User::factory()->create(['is_active' => true]);
        $this->guruUser->roles()->attach($guruRole->id);
        $staffGuru = StaffMember::factory()->create(['user_id' => $this->guruUser->id, 'full_name' => 'Guru Fikih']);
        $teacherGuru = Teacher::create(['staff_member_id' => $staffGuru->id, 'primary_education_unit_id' => $unit->id, 'is_tahfidz_mentor' => false]);

        $this->kepalaUser = User::factory()->create(['is_active' => true, 'name' => 'KH. Pimpinan Madrasah']);
        $this->kepalaUser->roles()->attach($kepalaRole->id);

        $this->class7A = Classroom::create([
            'academic_year_id' => $year->id,
            'education_unit_id' => $unit->id,
            'homeroom_teacher_id' => $teacherWali7A->id,
            'code' => '7A',
            'name' => 'Kelas 7A',
            'grade_level' => '7',
            'grade_order' => 7,
            'is_active' => true,
        ]);
        $this->class7B = Classroom::create([
            'academic_year_id' => $year->id,
            'education_unit_id' => $unit->id,
            'homeroom_teacher_id' => $teacherWali7B->id,
            'code' => '7B',
            'name' => 'Kelas 7B',
            'grade_level' => '7',
            'grade_order' => 7,
            'is_active' => true,
        ]);

        $this->assignment7A = TeachingAssignment::create([
            'academic_year_id' => $year->id,
            'semester_id' => $this->semester->id,
            'classroom_id' => $this->class7A->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacherGuru->id,
            'is_active' => true,
        ]);

        $student7A = Student::factory()->create(['education_unit_id' => $unit->id, 'full_name' => 'Santri 7A']);
        $this->enrollment7A = StudentEnrollment::create([
            'student_id' => $student7A->id,
            'academic_year_id' => $year->id,
            'education_unit_id' => $unit->id,
            'classroom_id' => $this->class7A->id,
            'status' => StudentEnrollment::STATUS_ACTIVE,
            'active_track_key' => StudentEnrollment::makeActiveTrackKey($student7A->id, $year->id, $unit->id),
            'started_at' => '2026-07-01',
        ]);

        app(GradeEntryService::class)->saveAssignmentScores(
            $this->assignment7A,
            [[
                'student_enrollment_id' => $this->enrollment7A->id,
                'scores' => [
                    $this->tgsComponent->id => 80.0,
                    $this->pasComponent->id => 80.0,
                ],
            ]],
            $this->guruUser,
            true,
        );

        $student7B = Student::factory()->create(['education_unit_id' => $unit->id, 'full_name' => 'Santri 7B']);
        $enrollment7B = StudentEnrollment::create([
            'student_id' => $student7B->id,
            'academic_year_id' => $year->id,
            'education_unit_id' => $unit->id,
            'classroom_id' => $this->class7B->id,
            'status' => StudentEnrollment::STATUS_ACTIVE,
            'active_track_key' => StudentEnrollment::makeActiveTrackKey($student7B->id, $year->id, $unit->id),
            'started_at' => '2026-07-01',
        ]);

        $this->card7B = ReportCard::create([
            'student_id' => $student7B->id,
            'student_enrollment_id' => $enrollment7B->id,
            'academic_year_id' => $year->id,
            'semester_id' => $this->semester->id,
            'education_unit_id' => $unit->id,
            'classroom_id' => $this->class7B->id,
            'status' => ReportCard::STATUS_DRAFT,
        ]);
    }

    public function test_wali_kelas_is_strictly_scoped_to_own_homeroom_classroom(): void
    {
        // Wali 7A cannot view or verify 7B report card
        $this->actingAs($this->wali7AUser)
            ->get(route('report-cards.show', $this->card7B))
            ->assertForbidden();

        $this->actingAs($this->wali7AUser)
            ->post(route('report-cards.verify', $this->card7B))
            ->assertForbidden();

        $this->actingAs($this->wali7AUser)
            ->post(route('report-cards.classrooms.verify-all', $this->class7B), ['semester_id' => $this->semester->id])
            ->assertForbidden();
    }

    public function test_full_sequential_workflow_locking_concurrency_and_audited_post_finalization_revision(): void
    {
        $card7A = ReportCard::query()->where('classroom_id', $this->class7A->id)->firstOrFail();
        $subjectScore = SubjectScore::query()->where('report_card_id', $card7A->id)->firstOrFail();

        // 1. Kepala Sekolah cannot finalize directly from draft (skip stage forbidden)
        $this->actingAs($this->kepalaUser)
            ->from(route('report-cards.show', $card7A))
            ->post(route('report-cards.finalize', $card7A))
            ->assertSessionHasErrors('status');

        // 2. Stale expected_updated_at rejected cleanly on workflow transitions
        $staleTimestamp = $card7A->updated_at->subMinute()->toIso8601String();
        $this->actingAs($this->wali7AUser)
            ->from(route('report-cards.show', $card7A))
            ->post(route('report-cards.verify', $card7A), ['expected_updated_at' => $staleTimestamp])
            ->assertSessionHasErrors('expected_updated_at');

        // 3. Wali Kelas updates homeroom attendance/notes & verifies 7A
        $this->actingAs($this->wali7AUser)
            ->put(route('report-cards.homeroom.update', $card7A), [
                'sick_days' => 1,
                'excused_days' => 0,
                'unexcused_days' => 0,
                'conduct_grade' => 'Sangat Baik',
                'conduct_notes' => 'Akhlak sangat baik di kelas & asrama.',
                'homeroom_notes' => 'Pertahankan semangat mengaji dan belajar.',
            ])
            ->assertRedirect();

        $this->actingAs($this->wali7AUser)
            ->post(route('report-cards.verify', $card7A))
            ->assertRedirect();
        $this->assertSame(ReportCard::STATUS_VERIFIED, $card7A->fresh()->status);

        // 4. Kepala Sekolah approves, finalizes (minting QR token & locking), and publishes via classroom bulk or single route
        $this->actingAs($this->kepalaUser)
            ->post(route('report-cards.approve', $card7A))
            ->assertRedirect();
        $this->assertSame(ReportCard::STATUS_APPROVED, $card7A->fresh()->status);

        $this->actingAs($this->kepalaUser)
            ->post(route('report-cards.finalize', $card7A))
            ->assertRedirect();

        $card7A->refresh();
        $this->assertSame(ReportCard::STATUS_FINALIZED, $card7A->status);
        $this->assertNotEmpty($card7A->document_number);
        $this->assertNotEmpty($card7A->verification_token);

        // 5. Regular teacher edit is blocked after finalization
        $this->actingAs($this->guruUser)
            ->from(route('report-cards.grading.index'))
            ->post(route('report-cards.grading.save', $this->assignment7A), [
                'rows' => [[
                    'student_enrollment_id' => $this->enrollment7A->id,
                    'scores' => [
                        $this->tgsComponent->id => 95,
                        $this->pasComponent->id => 95,
                    ],
                ]],
            ])
            ->assertSessionHasErrors('rows');

        // 6. Publish report card
        $this->actingAs($this->kepalaUser)
            ->post(route('report-cards.publish', $card7A))
            ->assertRedirect();
        $this->assertSame(ReportCard::STATUS_PUBLISHED, $card7A->fresh()->status);

        // 7. Audited post-finalization revision (PAS 80 -> 95 -> weighted: 80*0.4 + 95*0.6 = 32 + 57 = 89.00, B)
        $this->actingAs($this->wali7AUser)
            ->post(route('report-cards.revise', $card7A), [
                'subject_score_id' => $subjectScore->id,
                'assessment_component_id' => $this->pasComponent->id,
                'new_score' => 95,
                'reason' => 'Koreksi input lembar jawaban PAS santri.',
            ])
            ->assertForbidden();

        $this->actingAs($this->kepalaUser)
            ->post(route('report-cards.revise', $card7A), [
                'subject_score_id' => $subjectScore->id,
                'assessment_component_id' => $this->pasComponent->id,
                'new_score' => 95,
                'reason' => 'Koreksi input lembar jawaban PAS santri yang terverifikasi panitia ujian.',
            ])
            ->assertRedirect();

        $card7A->refresh();
        $subjectScore->refresh();

        $this->assertSame(1, $card7A->revision_number);
        $this->assertEquals(89.00, (float) $subjectScore->final_score);
        $this->assertEquals(89.00, (float) $card7A->final_average);

        $this->assertDatabaseHas('report_card_revisions', [
            'report_card_id' => $card7A->id,
            'revision_number' => 1,
            'revised_by' => $this->kepalaUser->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'report_card.revised',
            'module' => 'report-cards',
            'auditable_id' => (string) $card7A->id,
        ]);
    }
}

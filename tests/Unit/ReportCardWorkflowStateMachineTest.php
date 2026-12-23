<?php

namespace Tests\Unit;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\AcademicYear;
use App\Modules\ManajemenAkademik\Models\Classroom;
use App\Modules\ManajemenAkademik\Models\Semester;
use App\Modules\ManajemenAkademik\Models\StudentEnrollment;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\RaporOnline\Models\ReportCard;
use App\Modules\RaporOnline\Services\ReportCardWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ReportCardWorkflowStateMachineTest extends TestCase
{
    use RefreshDatabase;

    private ReportCard $reportCard;

    private User $actor;

    private ReportCardWorkflowService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actor = User::factory()->create(['is_active' => true]);
        $this->service = app(ReportCardWorkflowService::class);

        $unit = EducationUnit::factory()->create(['code' => 'MTs']);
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
        $classroom = Classroom::create([
            'academic_year_id' => $year->id,
            'education_unit_id' => $unit->id,
            'code' => '7A',
            'name' => 'Kelas 7A',
            'grade_level' => '7',
            'grade_order' => 7,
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

        $this->reportCard = ReportCard::create([
            'student_id' => $student->id,
            'student_enrollment_id' => $enrollment->id,
            'academic_year_id' => $year->id,
            'semester_id' => $semester->id,
            'education_unit_id' => $unit->id,
            'classroom_id' => $classroom->id,
            'status' => ReportCard::STATUS_DRAFT,
        ]);
    }

    public function test_skipping_verification_to_finalize_or_approve_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        $this->service->finalize($this->reportCard, $this->actor);
    }

    public function test_sequential_workflow_and_return_to_draft_and_post_finalization_lock(): void
    {
        // draft -> verified -> returnToDraft -> draft
        $verified = $this->service->verify($this->reportCard, $this->actor);
        $this->assertSame(ReportCard::STATUS_VERIFIED, $verified->status);
        $this->assertFalse($verified->isEditableByTeacher());

        $returned = $this->service->returnToDraft($verified, $this->actor);
        $this->assertSame(ReportCard::STATUS_DRAFT, $returned->status);
        $this->assertTrue($returned->isEditableByTeacher());

        // draft -> verified -> approved -> finalized -> published
        $verified = $this->service->verify($returned, $this->actor);
        $approved = $this->service->approve($verified, $this->actor);
        $this->assertSame(ReportCard::STATUS_APPROVED, $approved->status);

        $finalized = $this->service->finalize($approved, $this->actor);
        $this->assertSame(ReportCard::STATUS_FINALIZED, $finalized->status);
        $this->assertTrue($finalized->isLocked());
        $this->assertNotEmpty($finalized->document_number);
        $this->assertNotEmpty($finalized->verification_token);

        $published = $this->service->publish($finalized, $this->actor);
        $this->assertSame(ReportCard::STATUS_PUBLISHED, $published->status);

        // Returning locked report card to draft must fail
        $this->expectException(ValidationException::class);
        $this->service->returnToDraft($published, $this->actor);
    }
}

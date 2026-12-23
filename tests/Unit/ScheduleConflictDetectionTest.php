<?php

namespace Tests\Unit;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\AcademicYear;
use App\Modules\ManajemenAkademik\Models\Classroom;
use App\Modules\ManajemenAkademik\Models\Curriculum;
use App\Modules\ManajemenAkademik\Models\Semester;
use App\Modules\ManajemenAkademik\Models\Subject;
use App\Modules\ManajemenAkademik\Models\TeachingAssignment;
use App\Modules\ManajemenAkademik\Services\ScheduleService;
use App\Modules\MasterDataPegawai\Models\StaffMember;
use App\Modules\MasterDataPegawai\Models\Teacher;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use Database\Seeders\AcademicBaselineSeeder;
use Database\Seeders\EducationUnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ScheduleConflictDetectionTest extends TestCase
{
    use RefreshDatabase;

    private ScheduleService $service;

    private User $actor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([EducationUnitSeeder::class, AcademicBaselineSeeder::class]);
        $this->service = app(ScheduleService::class);
        $this->actor = User::factory()->create();
    }

    public function test_teacher_and_classroom_conflict_detection_allows_exact_adjacent_slots_and_self_update(): void
    {
        $year = AcademicYear::query()->active()->firstOrFail();
        $semester = Semester::query()->active()->firstOrFail();
        $mts = EducationUnit::query()->where('code', 'MTs')->firstOrFail();
        $curriculum = Curriculum::query()->where('education_unit_id', $mts->id)->firstOrFail();
        $subjectA = Subject::factory()->create(['curriculum_id' => $curriculum->id, 'education_unit_id' => $mts->id]);
        $subjectB = Subject::factory()->create(['curriculum_id' => $curriculum->id, 'education_unit_id' => $mts->id]);

        $teacherA = $this->createTeacher('Ust. Ahmad');
        $teacherB = $this->createTeacher('Ust. Bilal');

        $class7A = Classroom::factory()->create(['academic_year_id' => $year->id, 'education_unit_id' => $mts->id, 'name' => '7A']);
        $class7B = Classroom::factory()->create(['academic_year_id' => $year->id, 'education_unit_id' => $mts->id, 'name' => '7B']);

        $taTeacherAClass7A = TeachingAssignment::query()->create([
            'academic_year_id' => $year->id,
            'semester_id' => $semester->id,
            'classroom_id' => $class7A->id,
            'subject_id' => $subjectA->id,
            'teacher_id' => $teacherA->id,
            'weekly_hours' => 2,
        ]);
        $taTeacherAClass7B = TeachingAssignment::query()->create([
            'academic_year_id' => $year->id,
            'semester_id' => $semester->id,
            'classroom_id' => $class7B->id,
            'subject_id' => $subjectA->id,
            'teacher_id' => $teacherA->id,
            'weekly_hours' => 2,
        ]);
        $taTeacherBClass7A = TeachingAssignment::query()->create([
            'academic_year_id' => $year->id,
            'semester_id' => $semester->id,
            'classroom_id' => $class7A->id,
            'subject_id' => $subjectB->id,
            'teacher_id' => $teacherB->id,
            'weekly_hours' => 2,
        ]);

        // Slot 1: Class 7A with Teacher A on Monday 07:00 - 08:30
        $slot1 = $this->service->create([
            'teaching_assignment_id' => $taTeacherAClass7A->id,
            'day_of_week' => 1,
            'start_time' => '07:00',
            'end_time' => '08:30',
        ], $this->actor);

        // Teacher conflict: Teacher A in Class 7B overlapping 08:00 - 09:00
        try {
            $this->service->create([
                'teaching_assignment_id' => $taTeacherAClass7B->id,
                'day_of_week' => 1,
                'start_time' => '08:00',
                'end_time' => '09:00',
            ], $this->actor);
            $this->fail('Expected teacher schedule conflict ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('start_time', $e->errors());
        }

        // Classroom conflict: Teacher B in Class 7A overlapping 07:30 - 08:30
        try {
            $this->service->create([
                'teaching_assignment_id' => $taTeacherBClass7A->id,
                'day_of_week' => 1,
                'start_time' => '07:30',
                'end_time' => '08:30',
            ], $this->actor);
            $this->fail('Expected classroom schedule conflict ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('start_time', $e->errors());
        }

        // Exact adjacent slot 08:30 - 10:00 is allowed
        $slot2 = $this->service->create([
            'teaching_assignment_id' => $taTeacherAClass7B->id,
            'day_of_week' => 1,
            'start_time' => '08:30',
            'end_time' => '10:00',
        ], $this->actor);
        $this->assertNotNull($slot2->id);

        // Self-update slightly earlier (07:00 - 08:15) ignores own row and succeeds
        $updated = $this->service->update($slot1, [
            'day_of_week' => 1,
            'start_time' => '07:00',
            'end_time' => '08:15',
            'expected_updated_at' => $slot1->updated_at?->toIso8601String(),
        ], $this->actor);
        $this->assertSame('08:15', $updated->end_time);

        // Stale update fails optimistic concurrency guard
        $this->expectException(ValidationException::class);
        $this->service->update($updated, [
            'day_of_week' => 1,
            'start_time' => '07:00',
            'end_time' => '08:15',
            'expected_updated_at' => '2020-01-01T00:00:00+00:00',
        ], $this->actor);
    }

    private function createTeacher(string $name): Teacher
    {
        $staff = StaffMember::factory()->create([
            'full_name' => $name,
            'personnel_category' => 'guru_ustaz',
            'employment_status' => 'tetap',
        ]);

        return Teacher::query()->create(['staff_member_id' => $staff->id]);
    }
}

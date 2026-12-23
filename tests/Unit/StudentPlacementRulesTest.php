<?php

namespace Tests\Unit;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\AcademicYear;
use App\Modules\ManajemenAkademik\Models\Classroom;
use App\Modules\ManajemenAkademik\Models\StudentEnrollment;
use App\Modules\ManajemenAkademik\Services\StudentPlacementService;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\MasterDataSantri\Services\StudentService;
use Database\Seeders\AcademicBaselineSeeder;
use Database\Seeders\EducationUnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StudentPlacementRulesTest extends TestCase
{
    use RefreshDatabase;

    private StudentPlacementService $service;

    private User $actor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([EducationUnitSeeder::class, AcademicBaselineSeeder::class]);
        $this->service = app(StudentPlacementService::class);
        $this->actor = User::factory()->create();
    }

    public function test_dual_track_placement_prioritizes_formal_unit_in_student_summary_and_handles_transfer(): void
    {
        $year = AcademicYear::query()->active()->firstOrFail();
        $mts = EducationUnit::query()->where('code', 'MTs')->firstOrFail();
        $madin = EducationUnit::query()->where('code', 'MADIN')->firstOrFail();

        $mts7A = Classroom::factory()->create([
            'academic_year_id' => $year->id,
            'education_unit_id' => $mts->id,
            'name' => 'MTs 7A',
            'gender_policy' => 'campur',
            'capacity' => 30,
        ]);
        $mts7B = Classroom::factory()->create([
            'academic_year_id' => $year->id,
            'education_unit_id' => $mts->id,
            'name' => 'MTs 7B',
            'gender_policy' => 'campur',
            'capacity' => 30,
        ]);
        $madinUla = Classroom::factory()->create([
            'academic_year_id' => $year->id,
            'education_unit_id' => $madin->id,
            'name' => 'Madin Ula 1',
            'gender_policy' => 'campur',
            'capacity' => 30,
        ]);

        $student = Student::factory()->create([
            'education_unit_id' => $mts->id,
            'gender' => 'L',
            'status' => 'aktif',
        ]);

        // Place in Madin first -> summary becomes Madin Ula 1
        $this->service->place($madinUla, $student, [], $this->actor);
        $this->assertSame('Madin Ula 1', $student->fresh()->current_class_label);

        // Place concurrently in MTs 7A -> formal summary takes precedence
        $mtsEnrollment = $this->service->place($mts7A, $student, [], $this->actor);
        $this->assertSame('MTs 7A', $student->fresh()->current_class_label);
        $this->assertSame(2, StudentEnrollment::query()->where('student_id', $student->id)->active()->count());

        // Transfer MTs 7A -> MTs 7B updates summary cleanly
        $newEnrollment = $this->service->transfer($mtsEnrollment, $mts7B, ['notes' => 'Penyesuaian rombel'], $this->actor);
        $this->assertSame(StudentEnrollment::STATUS_TRANSFERRED, $mtsEnrollment->fresh()->status);
        $this->assertNull($mtsEnrollment->fresh()->active_track_key);
        $this->assertSame(StudentEnrollment::STATUS_ACTIVE, $newEnrollment->status);
        $this->assertSame('MTs 7B', $student->fresh()->current_class_label);
    }

    public function test_capacity_gender_policy_and_duplicate_track_guards(): void
    {
        $year = AcademicYear::query()->active()->firstOrFail();
        $mts = EducationUnit::query()->where('code', 'MTs')->firstOrFail();

        $putriRoom = Classroom::factory()->create([
            'academic_year_id' => $year->id,
            'education_unit_id' => $mts->id,
            'name' => 'MTs 7 Putri',
            'gender_policy' => 'putri',
            'capacity' => 1,
        ]);

        $maleStudent = Student::factory()->create(['education_unit_id' => $mts->id, 'gender' => 'L', 'status' => 'aktif']);
        $femaleA = Student::factory()->create(['education_unit_id' => $mts->id, 'gender' => 'P', 'status' => 'aktif']);
        $femaleB = Student::factory()->create(['education_unit_id' => $mts->id, 'gender' => 'P', 'status' => 'aktif']);

        try {
            $this->service->place($putriRoom, $maleStudent, [], $this->actor);
            $this->fail('Expected gender mismatch ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('student_id', $e->errors());
        }

        $this->service->place($putriRoom, $femaleA, [], $this->actor);

        // Duplicate same track
        try {
            $this->service->place($putriRoom, $femaleA, [], $this->actor);
            $this->fail('Expected duplicate placement ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('student_id', $e->errors());
        }

        // Capacity exceeded
        $this->expectException(ValidationException::class);
        $this->service->place($putriRoom, $femaleB, [], $this->actor);
    }

    public function test_student_leaving_pondok_closes_active_enrollments_and_frees_capacity(): void
    {
        $year = AcademicYear::query()->active()->firstOrFail();
        $mts = EducationUnit::query()->where('code', 'MTs')->firstOrFail();
        $classroom = Classroom::factory()->create([
            'academic_year_id' => $year->id,
            'education_unit_id' => $mts->id,
            'capacity' => 1,
            'gender_policy' => 'campur',
        ]);

        $student = Student::factory()->create(['education_unit_id' => $mts->id, 'status' => 'aktif']);
        $enrollment = $this->service->place($classroom, $student, [], $this->actor);

        app(StudentService::class)->update($student, [
            'education_unit_id' => $mts->id,
            'nis' => $student->nis,
            'full_name' => $student->full_name,
            'gender' => $student->gender,
            'entry_year' => $student->entry_year,
            'status' => 'keluar',
        ], $this->actor);

        $this->assertSame(StudentEnrollment::STATUS_WITHDRAWN, $enrollment->fresh()->status);
        $this->assertNull($enrollment->fresh()->active_track_key);
        $this->assertNull($student->fresh()->current_class_label);
        $this->assertSame(0, $classroom->activeEnrollments()->count());
    }
}

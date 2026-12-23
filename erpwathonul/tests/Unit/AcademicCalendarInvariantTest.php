<?php

namespace Tests\Unit;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\AcademicYear;
use App\Modules\ManajemenAkademik\Models\Classroom;
use App\Modules\ManajemenAkademik\Models\Semester;
use App\Modules\ManajemenAkademik\Services\AcademicCalendarService;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use Database\Seeders\EducationUnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AcademicCalendarInvariantTest extends TestCase
{
    use RefreshDatabase;

    private AcademicCalendarService $service;

    private User $actor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EducationUnitSeeder::class);
        $this->service = app(AcademicCalendarService::class);
        $this->actor = User::factory()->create();
    }

    public function test_activating_academic_year_maintains_single_active_year_invariant(): void
    {
        $yearA = $this->service->createYear([
            'code' => '2026-2027',
            'name' => 'Tahun Ajaran 2026/2027',
            'start_date' => '2026-07-01',
            'end_date' => '2027-06-30',
        ], $this->actor);

        $yearB = $this->service->createYear([
            'code' => '2027-2028',
            'name' => 'Tahun Ajaran 2027/2028',
            'start_date' => '2027-07-01',
            'end_date' => '2028-06-30',
        ], $this->actor);

        $this->service->activateYear($yearA, $this->actor);
        $this->assertTrue($yearA->fresh()->is_active);
        $this->assertSame('aktif', $yearA->fresh()->status);

        $this->service->activateYear($yearB, $this->actor);
        $this->assertFalse($yearA->fresh()->is_active);
        $this->assertSame('selesai', $yearA->fresh()->status);
        $this->assertTrue($yearB->fresh()->is_active);
        $this->assertSame(1, AcademicYear::query()->where('is_active', true)->count());
    }

    public function test_activating_semester_activates_parent_year_and_deactivates_other_semesters(): void
    {
        $yearA = $this->service->createYear([
            'code' => '2026-2027',
            'name' => 'Tahun Ajaran 2026/2027',
            'start_date' => '2026-07-01',
            'end_date' => '2027-06-30',
        ], $this->actor);
        $yearB = $this->service->createYear([
            'code' => '2027-2028',
            'name' => 'Tahun Ajaran 2027/2028',
            'start_date' => '2027-07-01',
            'end_date' => '2028-06-30',
        ], $this->actor);

        $semA = $this->service->createSemester([
            'academic_year_id' => $yearA->id,
            'code' => '2026-2027-1',
            'name' => 'Ganjil 2026/2027',
            'term_order' => 1,
            'start_date' => '2026-07-01',
            'end_date' => '2026-12-20',
        ], $this->actor);
        $semB = $this->service->createSemester([
            'academic_year_id' => $yearB->id,
            'code' => '2027-2028-1',
            'name' => 'Ganjil 2027/2028',
            'term_order' => 1,
            'start_date' => '2027-07-01',
            'end_date' => '2027-12-20',
        ], $this->actor);

        $this->service->activateSemester($semA, $this->actor);
        $this->service->activateSemester($semB, $this->actor);

        $this->assertSame(1, AcademicYear::query()->where('is_active', true)->count());
        $this->assertSame(1, Semester::query()->where('is_active', true)->count());
        $this->assertTrue($yearB->fresh()->is_active);
        $this->assertFalse($yearA->fresh()->is_active);
        $this->assertTrue($semB->fresh()->is_active);
        $this->assertFalse($semA->fresh()->is_active);
    }

    public function test_semester_outside_parent_year_date_range_throws_validation_exception(): void
    {
        $year = $this->service->createYear([
            'code' => '2026-2027',
            'name' => 'Tahun Ajaran 2026/2027',
            'start_date' => '2026-07-01',
            'end_date' => '2027-06-30',
        ], $this->actor);

        $this->expectException(ValidationException::class);

        $this->service->createSemester([
            'academic_year_id' => $year->id,
            'code' => '2026-OUT',
            'name' => 'Semester Salah',
            'term_order' => 1,
            'start_date' => '2026-06-01',
            'end_date' => '2026-12-20',
        ], $this->actor);
    }

    public function test_delete_year_rejects_active_or_referenced_academic_year(): void
    {
        $year = $this->service->createYear([
            'code' => '2026-2027',
            'name' => 'Tahun Ajaran 2026/2027',
            'start_date' => '2026-07-01',
            'end_date' => '2027-06-30',
        ], $this->actor);
        $unit = EducationUnit::query()->firstOrFail();

        Classroom::factory()->create([
            'academic_year_id' => $year->id,
            'education_unit_id' => $unit->id,
        ]);

        $this->expectException(ValidationException::class);
        $this->service->deleteYear($year, $this->actor);
    }

    public function test_update_year_enforces_expected_updated_at_optimistic_concurrency(): void
    {
        $year = $this->service->createYear([
            'code' => '2026-2027',
            'name' => 'Tahun Ajaran 2026/2027',
            'start_date' => '2026-07-01',
            'end_date' => '2027-06-30',
        ], $this->actor);

        $this->expectException(ValidationException::class);

        $this->service->updateYear($year, [
            'code' => '2026-2027',
            'name' => 'Updated Stale',
            'start_date' => '2026-07-01',
            'end_date' => '2027-06-30',
            'expected_updated_at' => '2020-01-01T00:00:00+00:00',
        ], $this->actor);
    }
}

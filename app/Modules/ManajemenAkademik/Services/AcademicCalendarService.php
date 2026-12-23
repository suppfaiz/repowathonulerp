<?php

namespace App\Modules\ManajemenAkademik\Services;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\AcademicProgressionBatch;
use App\Modules\ManajemenAkademik\Models\AcademicYear;
use App\Modules\ManajemenAkademik\Models\Semester;
use App\Modules\ManajemenAkademik\Services\Concerns\ChecksConcurrency;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Coordinates academic year and semester lifecycle while strictly enforcing single-active invariants.
 */
class AcademicCalendarService
{
    use ChecksConcurrency;

    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createYear(array $data, User $actor): AcademicYear
    {
        return DB::transaction(function () use ($data, $actor): AcademicYear {
            $year = AcademicYear::query()->create([
                'code' => trim((string) $data['code']),
                'name' => trim((string) $data['name']),
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'is_active' => false,
                'status' => 'draft',
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $this->auditLogService->record(
                event: 'academic_year.created',
                module: 'academic',
                description: "Membuat tahun ajaran {$year->name} ({$year->code})",
                actor: $actor,
                auditableType: AcademicYear::class,
                auditableId: (string) $year->id,
                newValues: $year->only(['code', 'name', 'start_date', 'end_date', 'status']),
            );

            return $year;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateYear(AcademicYear $academicYear, array $data, User $actor): AcademicYear
    {
        return DB::transaction(function () use ($academicYear, $data, $actor): AcademicYear {
            /** @var AcademicYear $locked */
            $locked = AcademicYear::query()->whereKey($academicYear->id)->lockForUpdate()->firstOrFail();

            $this->assertFreshTimestamp(
                $locked,
                $data['expected_updated_at'] ?? null,
                'Data tahun ajaran'
            );

            $old = $locked->only(['code', 'name', 'start_date', 'end_date', 'notes']);

            $locked->update([
                'code' => trim((string) $data['code']),
                'name' => trim((string) $data['name']),
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'notes' => $data['notes'] ?? null,
                'updated_by' => $actor->id,
            ]);

            $this->auditLogService->record(
                event: 'academic_year.updated',
                module: 'academic',
                description: "Memperbarui tahun ajaran {$locked->name} ({$locked->code})",
                actor: $actor,
                auditableType: AcademicYear::class,
                auditableId: (string) $locked->id,
                oldValues: $old,
                newValues: $locked->only(['code', 'name', 'start_date', 'end_date', 'notes']),
            );

            return $locked->fresh();
        });
    }

    public function activateYear(AcademicYear $academicYear, User $actor): AcademicYear
    {
        return DB::transaction(function () use ($academicYear, $actor): AcademicYear {
            /** @var AcademicYear $locked */
            $locked = AcademicYear::query()->whereKey($academicYear->id)->lockForUpdate()->firstOrFail();

            AcademicYear::query()
                ->where('id', '!=', $locked->id)
                ->where('is_active', true)
                ->lockForUpdate()
                ->get()
                ->each(function (AcademicYear $other) use ($actor): void {
                    $other->update([
                        'is_active' => false,
                        'status' => 'selesai',
                        'updated_by' => $actor->id,
                    ]);
                });

            Semester::query()
                ->where('academic_year_id', '!=', $locked->id)
                ->where('is_active', true)
                ->lockForUpdate()
                ->get()
                ->each(function (Semester $semester) use ($actor): void {
                    $semester->update([
                        'is_active' => false,
                        'status' => 'selesai',
                        'updated_by' => $actor->id,
                    ]);
                });

            $locked->update([
                'is_active' => true,
                'status' => 'aktif',
                'updated_by' => $actor->id,
            ]);

            $this->auditLogService->record(
                event: 'academic_year.activated',
                module: 'academic',
                description: "Mengaktifkan tahun ajaran {$locked->name} ({$locked->code})",
                actor: $actor,
                auditableType: AcademicYear::class,
                auditableId: (string) $locked->id,
                newValues: ['is_active' => true, 'status' => 'aktif'],
            );

            return $locked->fresh();
        });
    }

    public function deleteYear(AcademicYear $academicYear, User $actor): void
    {
        DB::transaction(function () use ($academicYear, $actor): void {
            /** @var AcademicYear $locked */
            $locked = AcademicYear::query()->whereKey($academicYear->id)->lockForUpdate()->firstOrFail();

            if ($locked->is_active) {
                throw ValidationException::withMessages([
                    'academic_year' => 'Tahun ajaran yang sedang aktif tidak dapat dihapus.',
                ]);
            }

            $hasReferences = $locked->semesters()->exists()
                || $locked->classrooms()->exists()
                || $locked->enrollments()->exists()
                || AcademicProgressionBatch::query()
                    ->where('source_academic_year_id', $locked->id)
                    ->orWhere('target_academic_year_id', $locked->id)
                    ->exists();

            if ($hasReferences) {
                throw ValidationException::withMessages([
                    'academic_year' => 'Tahun ajaran ini sudah memiliki semester, kelas, atau riwayat akademik sehingga tidak boleh dihapus.',
                ]);
            }

            $snapshot = $locked->only(['code', 'name', 'start_date', 'end_date', 'status']);
            $locked->update(['updated_by' => $actor->id]);
            $locked->delete();

            $this->auditLogService->record(
                event: 'academic_year.deleted',
                module: 'academic',
                description: "Menghapus tahun ajaran {$locked->name} ({$locked->code})",
                actor: $actor,
                auditableType: AcademicYear::class,
                auditableId: (string) $locked->id,
                oldValues: $snapshot,
            );
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createSemester(array $data, User $actor): Semester
    {
        return DB::transaction(function () use ($data, $actor): Semester {
            /** @var AcademicYear $year */
            $year = AcademicYear::query()->whereKey($data['academic_year_id'])->lockForUpdate()->firstOrFail();

            $this->ensureSemesterDatesInsideYear($year, (string) $data['start_date'], (string) $data['end_date']);

            $semester = Semester::query()->create([
                'academic_year_id' => $year->id,
                'code' => trim((string) $data['code']),
                'name' => trim((string) $data['name']),
                'term_order' => (int) $data['term_order'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'is_active' => false,
                'status' => 'draft',
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $this->auditLogService->record(
                event: 'semester.created',
                module: 'academic',
                description: "Membuat semester {$semester->name} pada {$year->code}",
                actor: $actor,
                auditableType: Semester::class,
                auditableId: (string) $semester->id,
                newValues: $semester->only(['code', 'name', 'term_order', 'start_date', 'end_date']),
            );

            return $semester;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateSemester(Semester $semester, array $data, User $actor): Semester
    {
        return DB::transaction(function () use ($semester, $data, $actor): Semester {
            /** @var Semester $locked */
            $locked = Semester::query()->whereKey($semester->id)->lockForUpdate()->firstOrFail();

            $this->assertFreshTimestamp(
                $locked,
                $data['expected_updated_at'] ?? null,
                'Data semester'
            );

            $year = AcademicYear::query()->findOrFail($locked->academic_year_id);
            $this->ensureSemesterDatesInsideYear($year, (string) $data['start_date'], (string) $data['end_date']);

            $old = $locked->only(['code', 'name', 'term_order', 'start_date', 'end_date']);

            $locked->update([
                'code' => trim((string) $data['code']),
                'name' => trim((string) $data['name']),
                'term_order' => (int) $data['term_order'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'updated_by' => $actor->id,
            ]);

            $this->auditLogService->record(
                event: 'semester.updated',
                module: 'academic',
                description: "Memperbarui semester {$locked->name} ({$locked->code})",
                actor: $actor,
                auditableType: Semester::class,
                auditableId: (string) $locked->id,
                oldValues: $old,
                newValues: $locked->only(['code', 'name', 'term_order', 'start_date', 'end_date']),
            );

            return $locked->fresh();
        });
    }

    public function activateSemester(Semester $semester, User $actor): Semester
    {
        return DB::transaction(function () use ($semester, $actor): Semester {
            /** @var Semester $locked */
            $locked = Semester::query()->whereKey($semester->id)->lockForUpdate()->firstOrFail();

            /** @var AcademicYear $parentYear */
            $parentYear = AcademicYear::query()->whereKey($locked->academic_year_id)->lockForUpdate()->firstOrFail();

            if (! $parentYear->is_active) {
                $this->activateYear($parentYear, $actor);
            }

            Semester::query()
                ->where('id', '!=', $locked->id)
                ->where('is_active', true)
                ->lockForUpdate()
                ->get()
                ->each(function (Semester $other) use ($actor): void {
                    $other->update([
                        'is_active' => false,
                        'status' => 'selesai',
                        'updated_by' => $actor->id,
                    ]);
                });

            $locked->update([
                'is_active' => true,
                'status' => 'aktif',
                'updated_by' => $actor->id,
            ]);

            $this->auditLogService->record(
                event: 'semester.activated',
                module: 'academic',
                description: "Mengaktifkan semester {$locked->name} ({$locked->code})",
                actor: $actor,
                auditableType: Semester::class,
                auditableId: (string) $locked->id,
                newValues: ['is_active' => true, 'status' => 'aktif'],
            );

            return $locked->fresh();
        });
    }

    public function deleteSemester(Semester $semester, User $actor): void
    {
        DB::transaction(function () use ($semester, $actor): void {
            /** @var Semester $locked */
            $locked = Semester::query()->whereKey($semester->id)->lockForUpdate()->firstOrFail();

            if ($locked->is_active) {
                throw ValidationException::withMessages([
                    'semester' => 'Semester yang sedang aktif tidak dapat dihapus.',
                ]);
            }

            if ($locked->teachingAssignments()->exists() || $locked->scheduleSlots()->exists()) {
                throw ValidationException::withMessages([
                    'semester' => 'Semester ini sudah memiliki penugasan guru atau jadwal pelajaran sehingga tidak boleh dihapus.',
                ]);
            }

            $snapshot = $locked->only(['code', 'name', 'term_order', 'start_date', 'end_date']);
            $locked->update(['updated_by' => $actor->id]);
            $locked->delete();

            $this->auditLogService->record(
                event: 'semester.deleted',
                module: 'academic',
                description: "Menghapus semester {$locked->name} ({$locked->code})",
                actor: $actor,
                auditableType: Semester::class,
                auditableId: (string) $locked->id,
                oldValues: $snapshot,
            );
        });
    }

    private function ensureSemesterDatesInsideYear(AcademicYear $year, string $startDate, string $endDate): void
    {
        $semStart = CarbonImmutable::parse($startDate)->startOfDay();
        $semEnd = CarbonImmutable::parse($endDate)->startOfDay();
        $yearStart = CarbonImmutable::parse($year->start_date)->startOfDay();
        $yearEnd = CarbonImmutable::parse($year->end_date)->startOfDay();

        if ($semStart->lt($yearStart) || $semEnd->gt($yearEnd)) {
            throw ValidationException::withMessages([
                'start_date' => "Rentang tanggal semester harus berada di dalam rentang tahun ajaran ({$yearStart->format('Y-m-d')} s/d {$yearEnd->format('Y-m-d')}).",
            ]);
        }
    }
}

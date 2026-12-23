<?php

namespace App\Modules\ManajemenAkademik\Services;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\AcademicProgressionBatch;
use App\Modules\ManajemenAkademik\Models\Classroom;
use App\Modules\ManajemenAkademik\Models\StudentEnrollment;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Executes atomic, audited mass classroom promotion, retention, and graduation batches.
 */
class AcademicProgressionService
{
    public function __construct(
        private readonly StudentPlacementService $placementService,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function promote(array $data, User $actor): AcademicProgressionBatch
    {
        return DB::transaction(function () use ($data, $actor): AcademicProgressionBatch {
            /** @var Classroom $sourceClassroom */
            $sourceClassroom = Classroom::query()->whereKey((int) $data['source_classroom_id'])->lockForUpdate()->firstOrFail();

            $promotedIds = array_values(array_unique(array_map('intval', $data['promoted_enrollment_ids'] ?? [])));
            $retainedIds = array_values(array_unique(array_map('intval', $data['retained_enrollment_ids'] ?? [])));

            if ($promotedIds === [] && $retainedIds === []) {
                throw ValidationException::withMessages([
                    'promoted_enrollment_ids' => 'Pilih minimal satu santri untuk dinaikkan atau ditetapkan tinggal kelas.',
                ]);
            }

            if (array_intersect($promotedIds, $retainedIds) !== []) {
                throw ValidationException::withMessages([
                    'promoted_enrollment_ids' => 'Santri yang sama tidak boleh dipilih sebagai naik kelas dan tinggal kelas sekaligus.',
                ]);
            }

            $targetClassroom = null;
            if ($promotedIds !== []) {
                if (empty($data['target_classroom_id'])) {
                    throw ValidationException::withMessages([
                        'target_classroom_id' => 'Pilih kelas tujuan untuk santri yang naik kelas.',
                    ]);
                }

                /** @var Classroom $targetClassroom */
                $targetClassroom = Classroom::query()->whereKey((int) $data['target_classroom_id'])->lockForUpdate()->firstOrFail();
                $this->assertValidTargetClassroom($sourceClassroom, $targetClassroom, 'target_classroom_id');
            }

            $retainedTarget = null;
            if ($retainedIds !== []) {
                if (empty($data['retained_target_classroom_id'])) {
                    throw ValidationException::withMessages([
                        'retained_target_classroom_id' => 'Pilih kelas tujuan pada tahun ajaran baru untuk santri yang tinggal kelas.',
                    ]);
                }

                /** @var Classroom $retainedTarget */
                $retainedTarget = Classroom::query()->whereKey((int) $data['retained_target_classroom_id'])->lockForUpdate()->firstOrFail();
                $this->assertValidTargetClassroom($sourceClassroom, $retainedTarget, 'retained_target_classroom_id');
            }

            if ($targetClassroom && $retainedTarget && $targetClassroom->id === $retainedTarget->id) {
                throw ValidationException::withMessages([
                    'retained_target_classroom_id' => 'Kelas tujuan tinggal kelas sebaiknya berbeda atau gunakan kelompok yang sesuai.',
                ]);
            }

            $promotedEnrollments = $this->loadAndValidateSourceEnrollments($sourceClassroom, $promotedIds, 'promoted_enrollment_ids');
            $retainedEnrollments = $this->loadAndValidateSourceEnrollments($sourceClassroom, $retainedIds, 'retained_enrollment_ids');

            if ($targetClassroom !== null) {
                $this->assertTargetFitsGroup($targetClassroom, $promotedEnrollments, 'target_classroom_id');
            }

            if ($retainedTarget !== null) {
                $this->assertTargetFitsGroup($retainedTarget, $retainedEnrollments, 'retained_target_classroom_id');
            }

            $effectiveDate = $data['effective_date'] ?? now()->toDateString();

            $batch = AcademicProgressionBatch::query()->create([
                'source_academic_year_id' => $sourceClassroom->academic_year_id,
                'target_academic_year_id' => ($targetClassroom ?? $retainedTarget)?->academic_year_id,
                'education_unit_id' => $sourceClassroom->education_unit_id,
                'source_classroom_id' => $sourceClassroom->id,
                'target_classroom_id' => $targetClassroom?->id ?? $retainedTarget?->id,
                'action_type' => AcademicProgressionBatch::ACTION_PROMOTE,
                'total_processed' => $promotedEnrollments->count() + $retainedEnrollments->count(),
                'promoted_count' => $promotedEnrollments->count(),
                'retained_count' => $retainedEnrollments->count(),
                'graduated_count' => 0,
                'executed_by' => $actor->id,
                'executed_at' => now(),
                'notes' => $data['notes'] ?? null,
            ]);

            if ($targetClassroom !== null) {
                $this->transitionGroup(
                    enrollments: $promotedEnrollments,
                    targetClassroom: $targetClassroom,
                    closedStatus: StudentEnrollment::STATUS_PROMOTED,
                    batch: $batch,
                    effectiveDate: $effectiveDate,
                    actor: $actor,
                );
            }

            if ($retainedTarget !== null) {
                $this->transitionGroup(
                    enrollments: $retainedEnrollments,
                    targetClassroom: $retainedTarget,
                    closedStatus: StudentEnrollment::STATUS_RETAINED,
                    batch: $batch,
                    effectiveDate: $effectiveDate,
                    actor: $actor,
                );
            }

            $this->auditLogService->record(
                event: 'progression.batch_promoted',
                module: 'academic',
                description: "Memproses kenaikan kelas batch dari {$sourceClassroom->name} ({$batch->promoted_count} naik, {$batch->retained_count} tinggal kelas)",
                actor: $actor,
                auditableType: AcademicProgressionBatch::class,
                auditableId: (string) $batch->id,
                newValues: $batch->only([
                    'source_classroom_id',
                    'target_classroom_id',
                    'total_processed',
                    'promoted_count',
                    'retained_count',
                ]),
            );

            return $batch;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function graduate(array $data, User $actor): AcademicProgressionBatch
    {
        return DB::transaction(function () use ($data, $actor): AcademicProgressionBatch {
            /** @var Classroom $sourceClassroom */
            $sourceClassroom = Classroom::query()->whereKey((int) $data['source_classroom_id'])->lockForUpdate()->firstOrFail();
            $enrollmentIds = array_values(array_unique(array_map('intval', $data['enrollment_ids'])));

            $enrollments = $this->loadAndValidateSourceEnrollments($sourceClassroom, $enrollmentIds, 'enrollment_ids');
            $effectiveDate = $data['effective_date'] ?? now()->toDateString();

            $batch = AcademicProgressionBatch::query()->create([
                'source_academic_year_id' => $sourceClassroom->academic_year_id,
                'target_academic_year_id' => null,
                'education_unit_id' => $sourceClassroom->education_unit_id,
                'source_classroom_id' => $sourceClassroom->id,
                'target_classroom_id' => null,
                'action_type' => AcademicProgressionBatch::ACTION_GRADUATE,
                'total_processed' => $enrollments->count(),
                'promoted_count' => 0,
                'retained_count' => 0,
                'graduated_count' => $enrollments->count(),
                'executed_by' => $actor->id,
                'executed_at' => now(),
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($enrollments as $enrollment) {
                /** @var Student $student */
                $student = Student::query()->whereKey($enrollment->student_id)->lockForUpdate()->firstOrFail();

                $enrollment->update([
                    'status' => StudentEnrollment::STATUS_GRADUATED,
                    'active_track_key' => null,
                    'ended_at' => $effectiveDate,
                    'progression_batch_id' => $batch->id,
                    'updated_by' => $actor->id,
                ]);

                $student->update([
                    'status' => 'lulus',
                    'status_changed_at' => now(),
                    'updated_by' => $actor->id,
                ]);

                $this->placementService->syncStudentClassSummary($student);

                if (class_exists(\App\Modules\ManajemenAsrama\Services\DormitoryService::class)) {
                    app(\App\Modules\ManajemenAsrama\Services\DormitoryService::class)
                        ->closeActivePlacementsForStudent($student, $actor, 'Kelulusan massal akademik');
                }
            }

            $this->auditLogService->record(
                event: 'progression.batch_graduated',
                module: 'academic',
                description: "Meluluskan {$batch->graduated_count} santri dari {$sourceClassroom->name}",
                actor: $actor,
                auditableType: AcademicProgressionBatch::class,
                auditableId: (string) $batch->id,
                newValues: [
                    'source_classroom_id' => $sourceClassroom->id,
                    'graduated_count' => $batch->graduated_count,
                ],
            );

            return $batch;
        });
    }

    private function assertValidTargetClassroom(Classroom $source, Classroom $target, string $errorField): void
    {
        if (! $target->is_active) {
            throw ValidationException::withMessages([
                $errorField => "Kelas tujuan {$target->name} sudah nonaktif.",
            ]);
        }

        if ($target->academic_year_id === $source->academic_year_id) {
            throw ValidationException::withMessages([
                $errorField => 'Kelas tujuan kenaikan/tinggal kelas harus berada pada tahun ajaran berikutnya.',
            ]);
        }

        if ($target->education_unit_id !== $source->education_unit_id) {
            throw ValidationException::withMessages([
                $errorField => 'Kelas tujuan harus berada pada unit pendidikan yang sama dengan kelas asal.',
            ]);
        }
    }

    /**
     * @param  list<int>  $ids
     * @return Collection<int, StudentEnrollment>
     */
    private function loadAndValidateSourceEnrollments(Classroom $source, array $ids, string $errorField): Collection
    {
        if ($ids === []) {
            return collect();
        }

        $enrollments = StudentEnrollment::query()
            ->with('student')
            ->whereIn('id', $ids)
            ->lockForUpdate()
            ->get();

        if ($enrollments->count() !== count($ids)) {
            throw ValidationException::withMessages([
                $errorField => 'Sebagian data penempatan santri tidak ditemukan.',
            ]);
        }

        foreach ($enrollments as $enrollment) {
            if ($enrollment->classroom_id !== $source->id || $enrollment->status !== StudentEnrollment::STATUS_ACTIVE) {
                throw ValidationException::withMessages([
                    $errorField => 'Semua santri yang diproses harus berstatus aktif pada kelas asal yang dipilih.',
                ]);
            }
        }

        return $enrollments;
    }

    /**
     * @param  Collection<int, StudentEnrollment>  $enrollments
     */
    private function assertTargetFitsGroup(Classroom $target, Collection $enrollments, string $errorField): void
    {
        $currentOccupancy = StudentEnrollment::query()
            ->where('classroom_id', $target->id)
            ->active()
            ->count();

        if ($currentOccupancy + $enrollments->count() > $target->capacity) {
            throw ValidationException::withMessages([
                $errorField => "Kapasitas kelas {$target->name} tidak mencukupi ({$currentOccupancy} terisi + {$enrollments->count()} baru > kapasitas {$target->capacity}).",
            ]);
        }

        foreach ($enrollments as $enrollment) {
            $student = $enrollment->student;

            if (! $student || $student->trashed() || $student->status !== 'aktif') {
                throw ValidationException::withMessages([
                    $errorField => "Santri {$student?->full_name} tidak berstatus aktif sehingga tidak dapat dipindahkan.",
                ]);
            }

            if ($target->gender_policy === 'putra' && $student->gender !== 'L') {
                throw ValidationException::withMessages([
                    $errorField => "Kelas tujuan {$target->name} khusus Putra (L), bertentangan dengan santri {$student->full_name}.",
                ]);
            }

            if ($target->gender_policy === 'putri' && $student->gender !== 'P') {
                throw ValidationException::withMessages([
                    $errorField => "Kelas tujuan {$target->name} khusus Putri (P), bertentangan dengan santri {$student->full_name}.",
                ]);
            }

            $trackKey = StudentEnrollment::makeActiveTrackKey(
                $student->id,
                $target->academic_year_id,
                $target->education_unit_id,
            );

            if (StudentEnrollment::query()->where('active_track_key', $trackKey)->exists()) {
                throw ValidationException::withMessages([
                    $errorField => "Santri {$student->full_name} sudah memiliki penempatan aktif pada tahun ajaran dan unit tujuan.",
                ]);
            }
        }
    }

    /**
     * @param  Collection<int, StudentEnrollment>  $enrollments
     */
    private function transitionGroup(
        Collection $enrollments,
        Classroom $targetClassroom,
        string $closedStatus,
        AcademicProgressionBatch $batch,
        string $effectiveDate,
        User $actor,
    ): void {
        foreach ($enrollments as $enrollment) {
            /** @var Student $student */
            $student = Student::query()->whereKey($enrollment->student_id)->lockForUpdate()->firstOrFail();

            $enrollment->update([
                'status' => $closedStatus,
                'active_track_key' => null,
                'ended_at' => $effectiveDate,
                'progression_batch_id' => $batch->id,
                'updated_by' => $actor->id,
            ]);

            StudentEnrollment::query()->create([
                'student_id' => $student->id,
                'academic_year_id' => $targetClassroom->academic_year_id,
                'education_unit_id' => $targetClassroom->education_unit_id,
                'classroom_id' => $targetClassroom->id,
                'progression_batch_id' => $batch->id,
                'status' => StudentEnrollment::STATUS_ACTIVE,
                'active_track_key' => StudentEnrollment::makeActiveTrackKey(
                    $student->id,
                    $targetClassroom->academic_year_id,
                    $targetClassroom->education_unit_id,
                ),
                'started_at' => $effectiveDate,
                'notes' => $batch->notes,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $this->placementService->syncStudentClassSummary($student);
        }
    }
}

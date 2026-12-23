<?php

namespace App\Modules\ManajemenAkademik\Services;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\Classroom;
use App\Modules\ManajemenAkademik\Models\StudentEnrollment;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Coordinates student classroom placement, intra-year transfers, and current_class_label synchronization.
 */
class StudentPlacementService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function place(Classroom $classroom, Student $student, array $data, User $actor): StudentEnrollment
    {
        return DB::transaction(function () use ($classroom, $student, $data, $actor): StudentEnrollment {
            /** @var Classroom $lockedClassroom */
            $lockedClassroom = Classroom::query()->whereKey($classroom->id)->lockForUpdate()->firstOrFail();
            /** @var Student $lockedStudent */
            $lockedStudent = Student::query()->whereKey($student->id)->lockForUpdate()->firstOrFail();

            $this->assertClassroomAcceptsStudent($lockedClassroom, $lockedStudent, 'student_id');

            $trackKey = StudentEnrollment::makeActiveTrackKey(
                $lockedStudent->id,
                $lockedClassroom->academic_year_id,
                $lockedClassroom->education_unit_id,
            );

            if (StudentEnrollment::query()->where('active_track_key', $trackKey)->exists()) {
                throw ValidationException::withMessages([
                    'student_id' => 'Santri sudah terdaftar pada kelas aktif untuk tahun ajaran dan unit pendidikan ini. Gunakan Pindah Kelas jika ingin memindahkan rombel.',
                ]);
            }

            $enrollment = StudentEnrollment::query()->create([
                'student_id' => $lockedStudent->id,
                'academic_year_id' => $lockedClassroom->academic_year_id,
                'education_unit_id' => $lockedClassroom->education_unit_id,
                'classroom_id' => $lockedClassroom->id,
                'status' => StudentEnrollment::STATUS_ACTIVE,
                'active_track_key' => $trackKey,
                'started_at' => $data['started_at'] ?? now()->toDateString(),
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $this->syncStudentClassSummary($lockedStudent);

            $this->auditLogService->record(
                event: 'enrollment.placed',
                module: 'academic',
                description: "Menempatkan santri {$lockedStudent->full_name} ke kelas {$lockedClassroom->name}",
                actor: $actor,
                auditableType: StudentEnrollment::class,
                auditableId: (string) $enrollment->id,
                newValues: [
                    'student_id' => $lockedStudent->id,
                    'classroom_id' => $lockedClassroom->id,
                    'status' => StudentEnrollment::STATUS_ACTIVE,
                ],
            );

            return $enrollment;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function transfer(
        StudentEnrollment $enrollment,
        Classroom $targetClassroom,
        array $data,
        User $actor
    ): StudentEnrollment {
        return DB::transaction(function () use ($enrollment, $targetClassroom, $data, $actor): StudentEnrollment {
            /** @var StudentEnrollment $lockedEnrollment */
            $lockedEnrollment = StudentEnrollment::query()->whereKey($enrollment->id)->lockForUpdate()->firstOrFail();

            if ($lockedEnrollment->status !== StudentEnrollment::STATUS_ACTIVE) {
                throw ValidationException::withMessages([
                    'target_classroom_id' => 'Hanya penempatan santri yang berstatus aktif yang dapat dipindahkan.',
                ]);
            }

            if ($lockedEnrollment->classroom_id === $targetClassroom->id) {
                throw ValidationException::withMessages([
                    'target_classroom_id' => 'Kelas tujuan tidak boleh sama dengan kelas saat ini.',
                ]);
            }

            /** @var Classroom $lockedTarget */
            $lockedTarget = Classroom::query()->whereKey($targetClassroom->id)->lockForUpdate()->firstOrFail();

            if (
                $lockedTarget->academic_year_id !== $lockedEnrollment->academic_year_id
                || $lockedTarget->education_unit_id !== $lockedEnrollment->education_unit_id
            ) {
                throw ValidationException::withMessages([
                    'target_classroom_id' => 'Perpindahan kelas harus berada dalam tahun ajaran dan unit pendidikan yang sama.',
                ]);
            }

            /** @var Student $lockedStudent */
            $lockedStudent = Student::query()->whereKey($lockedEnrollment->student_id)->lockForUpdate()->firstOrFail();

            $this->assertClassroomAcceptsStudent($lockedTarget, $lockedStudent, 'target_classroom_id');

            $effectiveDate = $data['effective_date'] ?? now()->toDateString();
            $oldClassroomId = $lockedEnrollment->classroom_id;

            $lockedEnrollment->update([
                'status' => StudentEnrollment::STATUS_TRANSFERRED,
                'active_track_key' => null,
                'ended_at' => $effectiveDate,
                'notes' => $data['notes'] ?? $lockedEnrollment->notes,
                'updated_by' => $actor->id,
            ]);

            $newEnrollment = StudentEnrollment::query()->create([
                'student_id' => $lockedStudent->id,
                'academic_year_id' => $lockedTarget->academic_year_id,
                'education_unit_id' => $lockedTarget->education_unit_id,
                'classroom_id' => $lockedTarget->id,
                'status' => StudentEnrollment::STATUS_ACTIVE,
                'active_track_key' => StudentEnrollment::makeActiveTrackKey(
                    $lockedStudent->id,
                    $lockedTarget->academic_year_id,
                    $lockedTarget->education_unit_id,
                ),
                'started_at' => $effectiveDate,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $this->syncStudentClassSummary($lockedStudent);

            $this->auditLogService->record(
                event: 'enrollment.transferred',
                module: 'academic',
                description: "Memindahkan santri {$lockedStudent->full_name} dari kelas #{$oldClassroomId} ke {$lockedTarget->name}",
                actor: $actor,
                auditableType: StudentEnrollment::class,
                auditableId: (string) $newEnrollment->id,
                oldValues: ['classroom_id' => $oldClassroomId, 'status' => StudentEnrollment::STATUS_ACTIVE],
                newValues: ['classroom_id' => $lockedTarget->id, 'status' => StudentEnrollment::STATUS_ACTIVE],
            );

            return $newEnrollment;
        });
    }

    public function closeActiveEnrollmentsForStudent(
        Student $student,
        User $actor,
        string $targetStatus = StudentEnrollment::STATUS_WITHDRAWN,
        ?string $notes = null
    ): int {
        $activeEnrollments = StudentEnrollment::query()
            ->where('student_id', $student->id)
            ->active()
            ->lockForUpdate()
            ->get();

        if ($activeEnrollments->isEmpty()) {
            $this->syncStudentClassSummary($student);

            return 0;
        }

        $today = now()->toDateString();

        foreach ($activeEnrollments as $enrollment) {
            $enrollment->update([
                'status' => $targetStatus,
                'active_track_key' => null,
                'ended_at' => $today,
                'notes' => $notes ?? $enrollment->notes,
                'updated_by' => $actor->id,
            ]);
        }

        $this->syncStudentClassSummary($student);

        $this->auditLogService->record(
            event: 'enrollment.auto_closed',
            module: 'academic',
            description: "Menutup {$activeEnrollments->count()} penempatan aktif santri {$student->full_name} karena status santri berubah",
            actor: $actor,
            auditableType: Student::class,
            auditableId: (string) $student->id,
            newValues: ['closed_status' => $targetStatus, 'count' => $activeEnrollments->count()],
        );

        return $activeEnrollments->count();
    }

    public function syncStudentClassSummary(Student $student): void
    {
        $activeEnrollments = StudentEnrollment::query()
            ->with(['classroom.educationUnit', 'academicYear'])
            ->where('student_id', $student->id)
            ->active()
            ->get();

        if ($activeEnrollments->isEmpty()) {
            $student->forceFill(['current_class_label' => null])->save();

            return;
        }

        $preferred = $activeEnrollments
            ->sortBy([
                fn (StudentEnrollment $e) => $e->academicYear?->is_active ? 0 : 1,
                fn (StudentEnrollment $e) => $e->classroom?->educationUnit?->category === 'formal' ? 0 : 1,
                fn (StudentEnrollment $e) => $e->classroom?->educationUnit?->level_order ?? 9999,
                fn (StudentEnrollment $e) => -$e->id,
            ])
            ->first();

        $student->forceFill([
            'current_class_label' => $preferred?->classroom?->name,
        ])->save();
    }

    private function assertClassroomAcceptsStudent(Classroom $classroom, Student $student, string $field): void
    {
        if (! $classroom->is_active) {
            throw ValidationException::withMessages([
                $field => 'Kelas yang dipilih sudah nonaktif dan tidak menerima penempatan santri.',
            ]);
        }

        if ($student->trashed() || $student->status !== 'aktif') {
            throw ValidationException::withMessages([
                $field => 'Hanya santri berstatus aktif yang dapat ditempatkan ke dalam kelas.',
            ]);
        }

        if ($classroom->gender_policy === 'putra' && $student->gender !== 'L') {
            throw ValidationException::withMessages([
                $field => 'Kelas ini khusus santri Putra (L).',
            ]);
        }

        if ($classroom->gender_policy === 'putri' && $student->gender !== 'P') {
            throw ValidationException::withMessages([
                $field => 'Kelas ini khusus santri Putri (P).',
            ]);
        }

        $currentOccupancy = StudentEnrollment::query()
            ->where('classroom_id', $classroom->id)
            ->active()
            ->count();

        if ($currentOccupancy >= $classroom->capacity) {
            throw ValidationException::withMessages([
                $field => "Kapasitas kelas {$classroom->name} sudah penuh ({$currentOccupancy}/{$classroom->capacity} santri).",
            ]);
        }
    }
}

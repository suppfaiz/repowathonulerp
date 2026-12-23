<?php

namespace App\Modules\ManajemenAkademik\Services;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\Classroom;
use App\Modules\ManajemenAkademik\Models\Semester;
use App\Modules\ManajemenAkademik\Models\Subject;
use App\Modules\ManajemenAkademik\Models\TeachingAssignment;
use App\Modules\ManajemenAkademik\Services\Concerns\ValidatesEligibleTeacher;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Coordinates subject-teacher assignments per classroom and semester.
 */
class TeachingAssignmentService
{
    use ValidatesEligibleTeacher;

    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function assign(array $data, User $actor): TeachingAssignment
    {
        $teacher = $this->assertEligibleTeacher((int) $data['teacher_id'], 'teacher_id');

        return DB::transaction(function () use ($data, $actor, $teacher): TeachingAssignment {
            /** @var Semester $semester */
            $semester = Semester::query()->findOrFail((int) $data['semester_id']);
            /** @var Classroom $classroom */
            $classroom = Classroom::query()->findOrFail((int) $data['classroom_id']);
            /** @var Subject $subject */
            $subject = Subject::query()->findOrFail((int) $data['subject_id']);

            if ($semester->academic_year_id !== $classroom->academic_year_id) {
                throw ValidationException::withMessages([
                    'semester_id' => 'Semester yang dipilih tidak berada pada tahun ajaran yang sama dengan kelas.',
                ]);
            }

            if ($subject->education_unit_id !== $classroom->education_unit_id) {
                throw ValidationException::withMessages([
                    'subject_id' => 'Mata pelajaran harus berasal dari unit pendidikan yang sama dengan kelas.',
                ]);
            }

            $duplicateExists = TeachingAssignment::query()
                ->where('semester_id', $semester->id)
                ->where('classroom_id', $classroom->id)
                ->where('subject_id', $subject->id)
                ->where('teacher_id', $teacher->id)
                ->exists();

            if ($duplicateExists) {
                throw ValidationException::withMessages([
                    'teacher_id' => 'Guru ini sudah ditugaskan mengampu mata pelajaran tersebut pada kelas dan semester yang sama.',
                ]);
            }

            $assignment = TeachingAssignment::query()->create([
                'academic_year_id' => $classroom->academic_year_id,
                'semester_id' => $semester->id,
                'classroom_id' => $classroom->id,
                'subject_id' => $subject->id,
                'teacher_id' => $teacher->id,
                'weekly_hours' => (int) $data['weekly_hours'],
                'is_active' => true,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $this->auditLogService->record(
                event: 'teaching_assignment.created',
                module: 'academic',
                description: "Menugaskan {$teacher->staffMember?->full_name} mengampu {$subject->name} di {$classroom->name}",
                actor: $actor,
                auditableType: TeachingAssignment::class,
                auditableId: (string) $assignment->id,
                newValues: $assignment->only(['semester_id', 'classroom_id', 'subject_id', 'teacher_id', 'weekly_hours']),
            );

            return $assignment;
        });
    }

    public function remove(TeachingAssignment $assignment, User $actor): void
    {
        DB::transaction(function () use ($assignment, $actor): void {
            /** @var TeachingAssignment $locked */
            $locked = TeachingAssignment::query()->whereKey($assignment->id)->lockForUpdate()->firstOrFail();

            if ($locked->scheduleSlots()->exists()) {
                throw ValidationException::withMessages([
                    'teaching_assignment' => 'Penugasan ini sudah memiliki slot jadwal pelajaran. Hapus slot jadwal terkait terlebih dahulu.',
                ]);
            }

            $snapshot = $locked->only(['semester_id', 'classroom_id', 'subject_id', 'teacher_id', 'weekly_hours']);
            $locked->delete();

            $this->auditLogService->record(
                event: 'teaching_assignment.deleted',
                module: 'academic',
                description: "Menghapus penugasan guru #{$locked->teacher_id} pada kelas #{$locked->classroom_id}",
                actor: $actor,
                auditableType: TeachingAssignment::class,
                auditableId: (string) $locked->id,
                oldValues: $snapshot,
            );
        });
    }
}

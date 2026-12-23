<?php

namespace App\Modules\ManajemenAkademik\Services;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\ScheduleSlot;
use App\Modules\ManajemenAkademik\Models\TeachingAssignment;
use App\Modules\ManajemenAkademik\Services\Concerns\ChecksConcurrency;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Manages weekly schedule slots with transactional teacher and classroom conflict prevention.
 */
class ScheduleService
{
    use ChecksConcurrency;

    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): ScheduleSlot
    {
        return DB::transaction(function () use ($data, $actor): ScheduleSlot {
            /** @var TeachingAssignment $assignment */
            $assignment = TeachingAssignment::query()
                ->with(['classroom', 'subject', 'teacher.staffMember'])
                ->findOrFail((int) $data['teaching_assignment_id']);

            if (! $assignment->is_active) {
                throw ValidationException::withMessages([
                    'teaching_assignment_id' => 'Penugasan guru ini sedang nonaktif dan tidak dapat dijadwalkan.',
                ]);
            }

            $dayOfWeek = (int) $data['day_of_week'];
            $startTime = (string) $data['start_time'];
            $endTime = (string) $data['end_time'];

            $this->assertNoConflicts(
                semesterId: $assignment->semester_id,
                teacherId: $assignment->teacher_id,
                classroomId: $assignment->classroom_id,
                dayOfWeek: $dayOfWeek,
                startTime: $startTime,
                endTime: $endTime,
            );

            $slot = ScheduleSlot::query()->create([
                'academic_year_id' => $assignment->academic_year_id,
                'semester_id' => $assignment->semester_id,
                'classroom_id' => $assignment->classroom_id,
                'teaching_assignment_id' => $assignment->id,
                'teacher_id' => $assignment->teacher_id,
                'subject_id' => $assignment->subject_id,
                'day_of_week' => $dayOfWeek,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'room_label' => $data['room_label'] ?? $assignment->classroom?->room_name,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $this->auditLogService->record(
                event: 'schedule_slot.created',
                module: 'academic',
                description: "Menambahkan slot jadwal {$assignment->subject?->name} ({$assignment->classroom?->name}) hari ke-{$dayOfWeek} {$startTime}–{$endTime}",
                actor: $actor,
                auditableType: ScheduleSlot::class,
                auditableId: (string) $slot->id,
                newValues: $slot->only(['semester_id', 'classroom_id', 'teacher_id', 'subject_id', 'day_of_week', 'start_time', 'end_time']),
            );

            return $slot;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(ScheduleSlot $slot, array $data, User $actor): ScheduleSlot
    {
        return DB::transaction(function () use ($slot, $data, $actor): ScheduleSlot {
            /** @var ScheduleSlot $locked */
            $locked = ScheduleSlot::query()->whereKey($slot->id)->lockForUpdate()->firstOrFail();

            $this->assertFreshTimestamp(
                $locked,
                $data['expected_updated_at'] ?? null,
                'Slot jadwal'
            );

            $assignmentId = (int) ($data['teaching_assignment_id'] ?? $locked->teaching_assignment_id);
            /** @var TeachingAssignment $assignment */
            $assignment = TeachingAssignment::query()->findOrFail($assignmentId);

            $dayOfWeek = (int) $data['day_of_week'];
            $startTime = (string) $data['start_time'];
            $endTime = (string) $data['end_time'];

            $this->assertNoConflicts(
                semesterId: $assignment->semester_id,
                teacherId: $assignment->teacher_id,
                classroomId: $assignment->classroom_id,
                dayOfWeek: $dayOfWeek,
                startTime: $startTime,
                endTime: $endTime,
                ignoreSlotId: $locked->id,
            );

            $old = $locked->only(['teaching_assignment_id', 'day_of_week', 'start_time', 'end_time', 'room_label']);

            $locked->update([
                'academic_year_id' => $assignment->academic_year_id,
                'semester_id' => $assignment->semester_id,
                'classroom_id' => $assignment->classroom_id,
                'teaching_assignment_id' => $assignment->id,
                'teacher_id' => $assignment->teacher_id,
                'subject_id' => $assignment->subject_id,
                'day_of_week' => $dayOfWeek,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'room_label' => $data['room_label'] ?? $locked->room_label,
                'notes' => $data['notes'] ?? null,
                'updated_by' => $actor->id,
            ]);

            $this->auditLogService->record(
                event: 'schedule_slot.updated',
                module: 'academic',
                description: "Memperbarui slot jadwal #{$locked->id} ({$startTime}–{$endTime})",
                actor: $actor,
                auditableType: ScheduleSlot::class,
                auditableId: (string) $locked->id,
                oldValues: $old,
                newValues: $locked->only(['teaching_assignment_id', 'day_of_week', 'start_time', 'end_time', 'room_label']),
            );

            return $locked->fresh();
        });
    }

    public function delete(ScheduleSlot $slot, User $actor): void
    {
        DB::transaction(function () use ($slot, $actor): void {
            /** @var ScheduleSlot $locked */
            $locked = ScheduleSlot::query()->whereKey($slot->id)->lockForUpdate()->firstOrFail();

            $snapshot = $locked->only(['semester_id', 'classroom_id', 'teacher_id', 'subject_id', 'day_of_week', 'start_time', 'end_time']);
            $locked->delete();

            $this->auditLogService->record(
                event: 'schedule_slot.deleted',
                module: 'academic',
                description: "Menghapus slot jadwal #{$locked->id}",
                actor: $actor,
                auditableType: ScheduleSlot::class,
                auditableId: (string) $locked->id,
                oldValues: $snapshot,
            );
        });
    }

    private function assertNoConflicts(
        int $semesterId,
        int $teacherId,
        int $classroomId,
        int $dayOfWeek,
        string $startTime,
        string $endTime,
        ?int $ignoreSlotId = null,
    ): void {
        $teacherConflict = ScheduleSlot::query()
            ->with(['classroom', 'subject'])
            ->where('semester_id', $semesterId)
            ->where('teacher_id', $teacherId)
            ->where('day_of_week', $dayOfWeek)
            ->when($ignoreSlotId !== null, fn ($q) => $q->where('id', '!=', $ignoreSlotId))
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->lockForUpdate()
            ->first();

        if ($teacherConflict !== null) {
            throw ValidationException::withMessages([
                'start_time' => sprintf(
                    'Bentrok jadwal guru: sudah mengajar %s di kelas %s (%s–%s).',
                    $teacherConflict->subject?->name ?? 'mapel lain',
                    $teacherConflict->classroom?->name ?? '-',
                    $teacherConflict->start_time,
                    $teacherConflict->end_time,
                ),
            ]);
        }

        $classroomConflict = ScheduleSlot::query()
            ->with(['teacher.staffMember', 'subject'])
            ->where('semester_id', $semesterId)
            ->where('classroom_id', $classroomId)
            ->where('day_of_week', $dayOfWeek)
            ->when($ignoreSlotId !== null, fn ($q) => $q->where('id', '!=', $ignoreSlotId))
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->lockForUpdate()
            ->first();

        if ($classroomConflict !== null) {
            throw ValidationException::withMessages([
                'start_time' => sprintf(
                    'Bentrok jadwal kelas: sudah terisi %s oleh %s (%s–%s).',
                    $classroomConflict->subject?->name ?? 'mapel lain',
                    $classroomConflict->teacher?->staffMember?->full_name ?? 'guru lain',
                    $classroomConflict->start_time,
                    $classroomConflict->end_time,
                ),
            ]);
        }
    }
}

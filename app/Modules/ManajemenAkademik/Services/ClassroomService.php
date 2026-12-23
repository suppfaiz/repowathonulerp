<?php

namespace App\Modules\ManajemenAkademik\Services;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\Classroom;
use App\Modules\ManajemenAkademik\Services\Concerns\ChecksConcurrency;
use App\Modules\ManajemenAkademik\Services\Concerns\ValidatesEligibleTeacher;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use Illuminate\Support\Facades\DB;

/**
 * Manages classrooms/rombels, capacity policies, and homeroom teacher assignments.
 */
class ClassroomService
{
    use ChecksConcurrency;
    use ValidatesEligibleTeacher;

    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): Classroom
    {
        if (! empty($data['homeroom_teacher_id'])) {
            $this->assertEligibleTeacher((int) $data['homeroom_teacher_id'], 'homeroom_teacher_id');
        }

        return DB::transaction(function () use ($data, $actor): Classroom {
            $classroom = Classroom::query()->create([
                'academic_year_id' => (int) $data['academic_year_id'],
                'education_unit_id' => (int) $data['education_unit_id'],
                'homeroom_teacher_id' => ! empty($data['homeroom_teacher_id']) ? (int) $data['homeroom_teacher_id'] : null,
                'code' => trim((string) $data['code']),
                'name' => trim((string) $data['name']),
                'grade_level' => trim((string) $data['grade_level']),
                'grade_order' => (int) $data['grade_order'],
                'room_name' => $data['room_name'] ?? null,
                'gender_policy' => $data['gender_policy'],
                'capacity' => (int) $data['capacity'],
                'is_active' => (bool) ($data['is_active'] ?? true),
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $this->auditLogService->record(
                event: 'classroom.created',
                module: 'academic',
                description: "Membuat kelas {$classroom->name} ({$classroom->code})",
                actor: $actor,
                auditableType: Classroom::class,
                auditableId: (string) $classroom->id,
                newValues: $classroom->only([
                    'academic_year_id',
                    'education_unit_id',
                    'homeroom_teacher_id',
                    'code',
                    'name',
                    'grade_level',
                    'grade_order',
                    'gender_policy',
                    'capacity',
                ]),
            );

            return $classroom;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Classroom $classroom, array $data, User $actor): Classroom
    {
        if (! empty($data['homeroom_teacher_id'])) {
            $this->assertEligibleTeacher((int) $data['homeroom_teacher_id'], 'homeroom_teacher_id');
        }

        return DB::transaction(function () use ($classroom, $data, $actor): Classroom {
            /** @var Classroom $locked */
            $locked = Classroom::query()->whereKey($classroom->id)->lockForUpdate()->firstOrFail();

            $this->assertFreshTimestamp(
                $locked,
                $data['expected_updated_at'] ?? null,
                'Data kelas'
            );

            $old = $locked->only([
                'homeroom_teacher_id',
                'code',
                'name',
                'grade_level',
                'grade_order',
                'room_name',
                'gender_policy',
                'capacity',
                'is_active',
            ]);

            $locked->update([
                'homeroom_teacher_id' => ! empty($data['homeroom_teacher_id']) ? (int) $data['homeroom_teacher_id'] : null,
                'code' => trim((string) $data['code']),
                'name' => trim((string) $data['name']),
                'grade_level' => trim((string) $data['grade_level']),
                'grade_order' => (int) $data['grade_order'],
                'room_name' => $data['room_name'] ?? null,
                'gender_policy' => $data['gender_policy'],
                'capacity' => (int) $data['capacity'],
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $locked->is_active,
                'notes' => $data['notes'] ?? null,
                'updated_by' => $actor->id,
            ]);

            $this->auditLogService->record(
                event: 'classroom.updated',
                module: 'academic',
                description: "Memperbarui kelas {$locked->name} ({$locked->code})",
                actor: $actor,
                auditableType: Classroom::class,
                auditableId: (string) $locked->id,
                oldValues: $old,
                newValues: $locked->only([
                    'homeroom_teacher_id',
                    'code',
                    'name',
                    'grade_level',
                    'grade_order',
                    'room_name',
                    'gender_policy',
                    'capacity',
                    'is_active',
                ]),
            );

            return $locked->fresh();
        });
    }
}

<?php

namespace App\Modules\ManajemenAkademik\Services;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\Curriculum;
use App\Modules\ManajemenAkademik\Models\Subject;
use App\Modules\ManajemenAkademik\Services\Concerns\ChecksConcurrency;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use Illuminate\Support\Facades\DB;

/**
 * Manages curricula and subjects across formal, diniyah, and tahfidz education units.
 */
class CurriculumSubjectService
{
    use ChecksConcurrency;

    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createCurriculum(array $data, User $actor): Curriculum
    {
        return DB::transaction(function () use ($data, $actor): Curriculum {
            $curriculum = Curriculum::query()->create([
                'education_unit_id' => (int) $data['education_unit_id'],
                'code' => trim((string) $data['code']),
                'name' => trim((string) $data['name']),
                'track' => $data['track'],
                'effective_year' => (int) $data['effective_year'],
                'is_active' => (bool) ($data['is_active'] ?? true),
                'description' => $data['description'] ?? null,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $this->auditLogService->record(
                event: 'curriculum.created',
                module: 'academic',
                description: "Membuat kurikulum {$curriculum->name} ({$curriculum->code})",
                actor: $actor,
                auditableType: Curriculum::class,
                auditableId: (string) $curriculum->id,
                newValues: $curriculum->only(['code', 'name', 'track', 'effective_year', 'education_unit_id', 'is_active']),
            );

            return $curriculum;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateCurriculum(Curriculum $curriculum, array $data, User $actor): Curriculum
    {
        return DB::transaction(function () use ($curriculum, $data, $actor): Curriculum {
            /** @var Curriculum $locked */
            $locked = Curriculum::query()->whereKey($curriculum->id)->lockForUpdate()->firstOrFail();

            $old = $locked->only(['code', 'name', 'track', 'effective_year', 'education_unit_id', 'is_active']);

            $locked->update([
                'education_unit_id' => (int) $data['education_unit_id'],
                'code' => trim((string) $data['code']),
                'name' => trim((string) $data['name']),
                'track' => $data['track'],
                'effective_year' => (int) $data['effective_year'],
                'is_active' => (bool) ($data['is_active'] ?? false),
                'description' => $data['description'] ?? null,
                'updated_by' => $actor->id,
            ]);

            $this->auditLogService->record(
                event: 'curriculum.updated',
                module: 'academic',
                description: "Memperbarui kurikulum {$locked->name} ({$locked->code})",
                actor: $actor,
                auditableType: Curriculum::class,
                auditableId: (string) $locked->id,
                oldValues: $old,
                newValues: $locked->only(['code', 'name', 'track', 'effective_year', 'education_unit_id', 'is_active']),
            );

            return $locked->fresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createSubject(array $data, User $actor): Subject
    {
        return DB::transaction(function () use ($data, $actor): Subject {
            /** @var Curriculum $curriculum */
            $curriculum = Curriculum::query()->findOrFail((int) $data['curriculum_id']);

            $subject = Subject::query()->create([
                'curriculum_id' => $curriculum->id,
                'education_unit_id' => $curriculum->education_unit_id,
                'code' => trim((string) $data['code']),
                'name' => trim((string) $data['name']),
                'category' => $data['category'],
                'grade_level' => isset($data['grade_level']) && trim((string) $data['grade_level']) !== ''
                    ? trim((string) $data['grade_level'])
                    : null,
                'weekly_hours' => (int) $data['weekly_hours'],
                'is_active' => (bool) ($data['is_active'] ?? true),
                'description' => $data['description'] ?? null,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $this->auditLogService->record(
                event: 'subject.created',
                module: 'academic',
                description: "Menambahkan mata pelajaran {$subject->name} ({$subject->code})",
                actor: $actor,
                auditableType: Subject::class,
                auditableId: (string) $subject->id,
                newValues: $subject->only(['code', 'name', 'category', 'grade_level', 'weekly_hours', 'curriculum_id']),
            );

            return $subject;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateSubject(Subject $subject, array $data, User $actor): Subject
    {
        return DB::transaction(function () use ($subject, $data, $actor): Subject {
            /** @var Subject $locked */
            $locked = Subject::query()->whereKey($subject->id)->lockForUpdate()->firstOrFail();

            $this->assertFreshTimestamp(
                $locked,
                $data['expected_updated_at'] ?? null,
                'Data mata pelajaran'
            );

            $old = $locked->only(['code', 'name', 'category', 'grade_level', 'weekly_hours', 'is_active']);

            $locked->update([
                'code' => trim((string) $data['code']),
                'name' => trim((string) $data['name']),
                'category' => $data['category'],
                'grade_level' => isset($data['grade_level']) && trim((string) $data['grade_level']) !== ''
                    ? trim((string) $data['grade_level'])
                    : null,
                'weekly_hours' => (int) $data['weekly_hours'],
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $locked->is_active,
                'description' => $data['description'] ?? null,
                'updated_by' => $actor->id,
            ]);

            $this->auditLogService->record(
                event: 'subject.updated',
                module: 'academic',
                description: "Memperbarui mata pelajaran {$locked->name} ({$locked->code})",
                actor: $actor,
                auditableType: Subject::class,
                auditableId: (string) $locked->id,
                oldValues: $old,
                newValues: $locked->only(['code', 'name', 'category', 'grade_level', 'weekly_hours', 'is_active']),
            );

            return $locked->fresh();
        });
    }

    public function toggleSubjectStatus(Subject $subject, User $actor): Subject
    {
        return DB::transaction(function () use ($subject, $actor): Subject {
            /** @var Subject $locked */
            $locked = Subject::query()->whereKey($subject->id)->lockForUpdate()->firstOrFail();

            $oldStatus = $locked->is_active;
            $locked->update([
                'is_active' => ! $oldStatus,
                'updated_by' => $actor->id,
            ]);

            $this->auditLogService->record(
                event: 'subject.status_toggled',
                module: 'academic',
                description: ($locked->is_active ? 'Mengaktifkan' : 'Menonaktifkan')." mata pelajaran {$locked->name} ({$locked->code})",
                actor: $actor,
                auditableType: Subject::class,
                auditableId: (string) $locked->id,
                oldValues: ['is_active' => $oldStatus],
                newValues: ['is_active' => $locked->is_active],
            );

            return $locked->fresh();
        });
    }
}

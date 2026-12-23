<?php

namespace App\Modules\MasterDataSantri\Services;

use App\Modules\CoreSystem\Models\User;
use App\Modules\MasterDataSantri\Models\Guardian;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\MasterDataSantri\Policies\StudentPolicy;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Coordinates guardian profiles, multi-child links, and active-link deletion guards.
 */
class GuardianService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): Guardian
    {
        return DB::transaction(function () use ($data, $actor): Guardian {
            $payload = $this->extractAttributes($data);
            $payload['public_id'] = (string) Str::ulid();
            $payload['is_active'] = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true;
            $payload['created_by'] = $actor->id;
            $payload['updated_by'] = $actor->id;

            $guardian = Guardian::query()->create($payload);

            $this->auditLogService->record(
                event: 'guardian.created',
                module: 'guardians',
                description: "Menambahkan wali santri {$guardian->full_name} ({$guardian->phone})",
                actor: $actor,
                auditableType: Guardian::class,
                auditableId: (string) $guardian->id,
                newValues: ['full_name' => $guardian->full_name, 'phone' => $guardian->phone, 'user_id' => $guardian->user_id],
            );

            $this->linkSelectedStudent($guardian, $data, $actor);

            return $guardian;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Guardian $guardian, array $data, User $actor): Guardian
    {
        return DB::transaction(function () use ($guardian, $data, $actor): Guardian {
            /** @var Guardian $locked */
            $locked = Guardian::query()->whereKey($guardian->id)->lockForUpdate()->firstOrFail();

            if (! empty($data['expected_updated_at'])) {
                $current = $locked->updated_at?->toIso8601String();
                if ($current !== null && $current !== $data['expected_updated_at']) {
                    throw ValidationException::withMessages([
                        'expected_updated_at' => 'Data wali ini baru saja diperbarui oleh pengguna lain. Muat ulang halaman sebelum menyimpan.',
                    ]);
                }
            }

            $old = [
                'full_name' => $locked->full_name,
                'phone' => $locked->phone,
                'user_id' => $locked->user_id,
                'is_active' => $locked->is_active,
            ];

            $payload = $this->extractAttributes($data);
            $payload['is_active'] = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : false;
            $payload['updated_by'] = $actor->id;

            $locked->update($payload);

            $this->auditLogService->record(
                event: 'guardian.updated',
                module: 'guardians',
                description: "Memperbarui data wali {$locked->full_name}",
                actor: $actor,
                auditableType: Guardian::class,
                auditableId: (string) $locked->id,
                oldValues: $old,
                newValues: [
                    'full_name' => $locked->full_name,
                    'phone' => $locked->phone,
                    'user_id' => $locked->user_id,
                    'is_active' => $locked->is_active,
                ],
            );

            $this->linkSelectedStudent($locked, $data, $actor);

            return $locked->fresh();
        });
    }

    /** @param array<string, mixed> $data */
    public function linkSelectedStudent(Guardian $guardian, array $data, User $actor): ?Student
    {
        if (empty($data['student_id'])) {
            return null;
        }
        abort_unless($actor->can('manage', Guardian::class) && $actor->can('viewAny', Student::class)
            && app(StudentPolicy::class)->hasBroadAccess($actor), 403);

        $student = Student::query()->findOrFail((int) $data['student_id']);
        if ($guardian->students()->whereKey($student->id)->exists()) {
            throw ValidationException::withMessages(['student_id' => 'Santri ini sudah tertaut.']);
        }

        $this->attachToStudent($student, $guardian, $data, $actor);

        return $student;
    }

    public function archive(Guardian $guardian, User $actor): void
    {
        DB::transaction(function () use ($guardian, $actor): void {
            /** @var Guardian $locked */
            $locked = Guardian::query()->whereKey($guardian->id)->lockForUpdate()->firstOrFail();

            if ($locked->students()->whereNull('students.deleted_at')->exists()) {
                throw new RuntimeException('Wali santri yang masih tertaut dengan santri aktif tidak dapat diarsipkan. Lepas tautan anak terlebih dahulu.');
            }

            $locked->updated_by = $actor->id;
            $locked->save();
            $locked->delete();

            $this->auditLogService->record(
                event: 'guardian.archived',
                module: 'guardians',
                description: "Mengarsipkan data wali {$locked->full_name}",
                actor: $actor,
                auditableType: Guardian::class,
                auditableId: (string) $locked->id,
                newValues: ['deleted_at' => now()->toIso8601String()],
            );
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function attachToStudent(Student $student, Guardian $guardian, array $data, User $actor): void
    {
        DB::transaction(function () use ($student, $guardian, $data, $actor): void {
            $student->guardians()->syncWithoutDetaching([
                $guardian->id => [
                    'relationship_type' => (string) $data['relationship_type'],
                    'is_primary_contact' => (bool) ($data['is_primary_contact'] ?? false),
                    'is_financial_responsible' => (bool) ($data['is_financial_responsible'] ?? false),
                    'lives_with_guardian' => array_key_exists('lives_with_guardian', $data) ? (bool) $data['lives_with_guardian'] : true,
                ],
            ]);

            $this->auditLogService->record(
                event: 'student.guardian_attached',
                module: 'guardians',
                description: "Menautkan wali {$guardian->full_name} ke santri {$student->full_name} ({$data['relationship_type']})",
                actor: $actor,
                auditableType: Student::class,
                auditableId: (string) $student->id,
                newValues: [
                    'guardian_id' => $guardian->id,
                    'guardian_name' => $guardian->full_name,
                    'relationship_type' => $data['relationship_type'],
                ],
            );
        });
    }

    public function detachFromStudent(Student $student, Guardian $guardian, User $actor): void
    {
        DB::transaction(function () use ($student, $guardian, $actor): void {
            $student->guardians()->detach($guardian->id);

            $this->auditLogService->record(
                event: 'student.guardian_detached',
                module: 'guardians',
                description: "Melepas tautan wali {$guardian->full_name} dari santri {$student->full_name}",
                actor: $actor,
                auditableType: Student::class,
                auditableId: (string) $student->id,
                oldValues: ['guardian_id' => $guardian->id, 'guardian_name' => $guardian->full_name],
            );
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function extractAttributes(array $data): array
    {
        return Arr::only($data, [
            'user_id',
            'full_name',
            'nik',
            'gender',
            'phone',
            'alternate_phone',
            'email',
            'occupation',
            'education_level',
            'monthly_income_range',
            'address_line',
            'city',
            'province',
            'postal_code',
            'notes',
        ]);
    }
}

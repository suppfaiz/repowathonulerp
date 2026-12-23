<?php

namespace App\Modules\MasterDataSantri\Services;

use App\Modules\CoreSystem\Models\User;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Manages formal, diniyah, and tahfidz educational units with audit tracking.
 */
class EducationUnitService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): EducationUnit
    {
        return DB::transaction(function () use ($data, $actor): EducationUnit {
            $unit = EducationUnit::query()->create([
                'public_id' => (string) Str::ulid(),
                'code' => trim((string) $data['code']),
                'name' => trim((string) $data['name']),
                'category' => (string) $data['category'],
                'level_order' => (int) ($data['level_order'] ?? 100),
                'description' => isset($data['description']) && $data['description'] !== '' ? trim((string) $data['description']) : null,
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            $this->auditLogService->record(
                event: 'education_unit.created',
                module: 'master-data',
                description: "Menambahkan unit pendidikan {$unit->code} ({$unit->name})",
                actor: $actor,
                auditableType: EducationUnit::class,
                auditableId: (string) $unit->id,
                newValues: [
                    'code' => $unit->code,
                    'name' => $unit->name,
                    'category' => $unit->category,
                    'is_active' => $unit->is_active,
                ],
            );

            return $unit;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(EducationUnit $unit, array $data, User $actor): EducationUnit
    {
        return DB::transaction(function () use ($unit, $data, $actor): EducationUnit {
            /** @var EducationUnit $locked */
            $locked = EducationUnit::query()->whereKey($unit->id)->lockForUpdate()->firstOrFail();

            if (! empty($data['expected_updated_at'])) {
                $current = $locked->updated_at?->toIso8601String();
                if ($current !== null && $current !== $data['expected_updated_at']) {
                    throw ValidationException::withMessages([
                        'expected_updated_at' => 'Data unit pendidikan telah diubah oleh pengguna lain. Muat ulang halaman sebelum menyimpan.',
                    ]);
                }
            }

            $old = [
                'code' => $locked->code,
                'name' => $locked->name,
                'category' => $locked->category,
                'level_order' => $locked->level_order,
                'is_active' => $locked->is_active,
            ];

            $locked->update([
                'code' => trim((string) $data['code']),
                'name' => trim((string) $data['name']),
                'category' => (string) $data['category'],
                'level_order' => (int) ($data['level_order'] ?? $locked->level_order),
                'description' => isset($data['description']) && $data['description'] !== '' ? trim((string) $data['description']) : null,
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : false,
            ]);

            $this->auditLogService->record(
                event: 'education_unit.updated',
                module: 'master-data',
                description: "Memperbarui unit pendidikan {$locked->code} ({$locked->name})",
                actor: $actor,
                auditableType: EducationUnit::class,
                auditableId: (string) $locked->id,
                oldValues: $old,
                newValues: [
                    'code' => $locked->code,
                    'name' => $locked->name,
                    'category' => $locked->category,
                    'level_order' => $locked->level_order,
                    'is_active' => $locked->is_active,
                ],
            );

            return $locked->fresh();
        });
    }
}

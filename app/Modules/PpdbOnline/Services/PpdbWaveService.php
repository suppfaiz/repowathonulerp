<?php

namespace App\Modules\PpdbOnline\Services;

use App\Modules\CoreSystem\Models\User;
use App\Modules\PpdbOnline\Models\PpdbWave;
use App\Modules\PpdbOnline\Services\Concerns\ChecksConcurrency;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use Illuminate\Support\Facades\DB;

/**
 * Manages PPDB admission waves with single-active-wave invariant and audit logging.
 */
class PpdbWaveService
{
    use ChecksConcurrency;

    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): PpdbWave
    {
        return DB::transaction(function () use ($data, $actor): PpdbWave {
            $wave = PpdbWave::query()->create([
                'academic_year_id' => (int) $data['academic_year_id'],
                'code' => strtoupper(trim((string) $data['code'])),
                'name' => trim((string) $data['name']),
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'quota' => isset($data['quota']) && $data['quota'] !== '' ? (int) $data['quota'] : null,
                'registration_fee' => isset($data['registration_fee']) && $data['registration_fee'] !== '' ? (float) $data['registration_fee'] : null,
                'requirements_summary' => $data['requirements_summary'] ?? null,
                'description' => $data['description'] ?? null,
                'is_active' => false,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $this->auditLogService->record(
                event: 'ppdb_wave.created',
                module: 'ppdb',
                description: "Membuat gelombang PPDB {$wave->name} ({$wave->code})",
                actor: $actor,
                auditableType: PpdbWave::class,
                auditableId: (string) $wave->id,
            );

            return $wave;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(PpdbWave $wave, array $data, User $actor): PpdbWave
    {
        return DB::transaction(function () use ($wave, $data, $actor): PpdbWave {
            /** @var PpdbWave $locked */
            $locked = PpdbWave::query()->whereKey($wave->id)->lockForUpdate()->firstOrFail();

            $this->assertFreshTimestamp($locked, $data['expected_updated_at'] ?? null, 'Gelombang PPDB');

            $locked->update([
                'academic_year_id' => (int) $data['academic_year_id'],
                'code' => strtoupper(trim((string) $data['code'])),
                'name' => trim((string) $data['name']),
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'quota' => isset($data['quota']) && $data['quota'] !== '' ? (int) $data['quota'] : null,
                'registration_fee' => isset($data['registration_fee']) && $data['registration_fee'] !== '' ? (float) $data['registration_fee'] : null,
                'requirements_summary' => $data['requirements_summary'] ?? null,
                'description' => $data['description'] ?? null,
                'updated_by' => $actor->id,
            ]);

            $this->auditLogService->record(
                event: 'ppdb_wave.updated',
                module: 'ppdb',
                description: "Memperbarui gelombang PPDB {$locked->name}",
                actor: $actor,
                auditableType: PpdbWave::class,
                auditableId: (string) $locked->id,
            );

            return $locked->fresh();
        });
    }

    public function activate(PpdbWave $wave, User $actor): PpdbWave
    {
        return DB::transaction(function () use ($wave, $actor): PpdbWave {
            /** @var PpdbWave $locked */
            $locked = PpdbWave::query()->whereKey($wave->id)->lockForUpdate()->firstOrFail();

            PpdbWave::query()
                ->where('id', '!=', $locked->id)
                ->where('is_active', true)
                ->update(['is_active' => false, 'updated_by' => $actor->id]);

            $locked->update([
                'is_active' => true,
                'updated_by' => $actor->id,
            ]);

            $this->auditLogService->record(
                event: 'ppdb_wave.activated',
                module: 'ppdb',
                description: "Mengaktifkan gelombang PPDB {$locked->name} ({$locked->code})",
                actor: $actor,
                auditableType: PpdbWave::class,
                auditableId: (string) $locked->id,
            );

            return $locked->fresh();
        });
    }
}

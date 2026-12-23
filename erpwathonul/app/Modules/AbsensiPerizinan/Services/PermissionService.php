<?php

namespace App\Modules\AbsensiPerizinan\Services;

use App\Modules\AbsensiPerizinan\Models\StudentPermission;
use App\Modules\CoreSystem\Models\User;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Manages student leave/exit permission requests, approvals, and late-return detection.
 */
class PermissionService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function requestPermission(array $data, User $actor): StudentPermission
    {
        $permission = StudentPermission::query()->create([
            'permission_number' => $this->generateUniqueNumber(),
            'student_id' => (int) $data['student_id'],
            'permission_type' => (string) $data['permission_type'],
            'reason' => trim((string) $data['reason']),
            'destination' => trim((string) $data['destination']),
            'pickup_person_name' => $data['pickup_person_name'] ?? null,
            'pickup_person_phone' => $data['pickup_person_phone'] ?? null,
            'departure_at' => Carbon::parse((string) $data['departure_at']),
            'expected_return_at' => Carbon::parse((string) $data['expected_return_at']),
            'status' => StudentPermission::STATUS_PENDING,
            'is_late' => false,
            'requested_by' => $actor->id,
        ]);

        $this->auditLogService->record(
            event: 'permission.requested',
            module: 'permissions',
            description: "Mengajukan izin {$permission->permission_number} untuk santri #{$permission->student_id} menuju {$permission->destination}.",
            actor: $actor,
            auditableType: StudentPermission::class,
            auditableId: $permission->public_id,
            newValues: $permission->only(['permission_number', 'permission_type', 'destination', 'status']),
        );

        return $permission;
    }

    public function approve(StudentPermission $permission, User $actor, ?string $notes = null): StudentPermission
    {
        return DB::transaction(function () use ($permission, $actor, $notes): StudentPermission {
            /** @var StudentPermission $locked */
            $locked = StudentPermission::query()->lockForUpdate()->findOrFail($permission->id);

            if ($locked->status !== StudentPermission::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pengajuan berstatus Menunggu Persetujuan yang dapat disetujui.',
                ]);
            }

            $locked->update([
                'status' => StudentPermission::STATUS_APPROVED,
                'approval_notes' => $notes,
                'approved_by' => $actor->id,
                'approved_at' => now(),
            ]);

            $this->auditLogService->record(
                event: 'permission.approved',
                module: 'permissions',
                description: "Menyetujui izin {$locked->permission_number}.",
                actor: $actor,
                auditableType: StudentPermission::class,
                auditableId: $locked->public_id,
                oldValues: ['status' => StudentPermission::STATUS_PENDING],
                newValues: ['status' => StudentPermission::STATUS_APPROVED, 'approved_by' => $actor->id],
            );

            return $locked->fresh();
        });
    }

    public function reject(StudentPermission $permission, User $actor, ?string $notes = null): StudentPermission
    {
        return DB::transaction(function () use ($permission, $actor, $notes): StudentPermission {
            /** @var StudentPermission $locked */
            $locked = StudentPermission::query()->lockForUpdate()->findOrFail($permission->id);

            if ($locked->status !== StudentPermission::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pengajuan berstatus Menunggu Persetujuan yang dapat ditolak.',
                ]);
            }

            $locked->update([
                'status' => StudentPermission::STATUS_REJECTED,
                'approval_notes' => $notes,
                'approved_by' => $actor->id,
                'approved_at' => now(),
            ]);

            $this->auditLogService->record(
                event: 'permission.rejected',
                module: 'permissions',
                description: "Menolak izin {$locked->permission_number}.",
                actor: $actor,
                auditableType: StudentPermission::class,
                auditableId: $locked->public_id,
                oldValues: ['status' => StudentPermission::STATUS_PENDING],
                newValues: ['status' => StudentPermission::STATUS_REJECTED, 'approval_notes' => $notes],
            );

            return $locked->fresh();
        });
    }

    public function recordReturn(
        StudentPermission $permission,
        User $actor,
        ?string $actualReturnedAt = null,
        ?string $notes = null,
    ): StudentPermission {
        return DB::transaction(function () use ($permission, $actor, $actualReturnedAt, $notes): StudentPermission {
            /** @var StudentPermission $locked */
            $locked = StudentPermission::query()->lockForUpdate()->findOrFail($permission->id);

            if ($locked->status !== StudentPermission::STATUS_APPROVED) {
                throw ValidationException::withMessages([
                    'status' => 'Kepulangan hanya dapat dicatat untuk izin yang berstatus Disetujui.',
                ]);
            }

            $returnedAt = $actualReturnedAt ? Carbon::parse($actualReturnedAt) : now();
            if ($locked->departure_at !== null && $returnedAt->lt($locked->departure_at)) {
                throw ValidationException::withMessages([
                    'actual_returned_at' => 'Waktu kembali aktual tidak boleh lebih awal dari waktu keluar izin.',
                ]);
            }

            $isLate = $locked->expected_return_at !== null && $returnedAt->greaterThan($locked->expected_return_at);

            $locked->update([
                'status' => StudentPermission::STATUS_RETURNED,
                'actual_returned_at' => $returnedAt,
                'is_late' => $isLate,
                'approval_notes' => $notes ?? $locked->approval_notes,
                'return_recorded_by' => $actor->id,
            ]);

            $this->auditLogService->record(
                event: 'permission.returned',
                module: 'permissions',
                description: "Mencatat kepulangan izin {$locked->permission_number}".($isLate ? ' (Terlambat).' : ' (Tepat Waktu).'),
                actor: $actor,
                auditableType: StudentPermission::class,
                auditableId: $locked->public_id,
                oldValues: ['status' => StudentPermission::STATUS_APPROVED],
                newValues: [
                    'status' => StudentPermission::STATUS_RETURNED,
                    'is_late' => $isLate,
                    'actual_returned_at' => $returnedAt->toIso8601String(),
                ],
            );

            return $locked->fresh();
        });
    }

    private function generateUniqueNumber(): string
    {
        do {
            $candidate = 'IZN-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));
        } while (StudentPermission::query()->where('permission_number', $candidate)->exists());

        return $candidate;
    }
}

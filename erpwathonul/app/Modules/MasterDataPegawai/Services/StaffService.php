<?php

namespace App\Modules\MasterDataPegawai\Services;

use App\Modules\CoreSystem\Models\User;
use App\Modules\MasterDataPegawai\Models\StaffMember;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use App\Modules\SystemSettingsAudit\Services\PrivateStorageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Throwable;

/**
 * Manages Guru/Ustaz and Pegawai lifecycle, 1:1 extensions, private photo storage, and audit logs.
 */
class StaffService
{
    public function __construct(
        private readonly PrivateStorageService $privateStorageService,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?UploadedFile $photo, User $actor): StaffMember
    {
        $newPhotoPath = null;
        if ($photo !== null) {
            $newPhotoPath = $this->storePhoto($photo);
        }

        try {
            return DB::transaction(function () use ($data, $newPhotoPath, $actor): StaffMember {
                $staff = StaffMember::query()->create([
                    'public_id' => (string) Str::ulid(),
                    'user_id' => ! empty($data['user_id']) ? (int) $data['user_id'] : null,
                    'employee_number' => $this->nullableTrim($data['employee_number'] ?? null),
                    'full_name' => trim((string) $data['full_name']),
                    'gender' => (string) $data['gender'],
                    'birth_place' => $this->nullableTrim($data['birth_place'] ?? null),
                    'birth_date' => ! empty($data['birth_date']) ? $data['birth_date'] : null,
                    'nik' => $this->nullableTrim($data['nik'] ?? null),
                    'phone' => $this->nullableTrim($data['phone'] ?? null),
                    'email' => $this->nullableTrim($data['email'] ?? null),
                    'address' => $this->nullableTrim($data['address'] ?? null),
                    'last_education' => $this->nullableTrim($data['last_education'] ?? null),
                    'major_field' => $this->nullableTrim($data['major_field'] ?? null),
                    'personnel_category' => (string) $data['personnel_category'],
                    'employment_status' => (string) ($data['employment_status'] ?? 'tetap'),
                    'join_date' => ! empty($data['join_date']) ? $data['join_date'] : null,
                    'photo_path' => $newPhotoPath,
                    'notes' => $this->nullableTrim($data['notes'] ?? null),
                    'created_by' => $actor->id,
                    'updated_by' => $actor->id,
                ]);

                $this->syncExtensions($staff, $data);

                $this->auditLogService->record(
                    event: 'staff_member.created',
                    module: 'staff',
                    description: "Menambahkan data SDM {$staff->full_name} ({$staff->personnel_category})",
                    actor: $actor,
                    auditableType: StaffMember::class,
                    auditableId: (string) $staff->id,
                    newValues: [
                        'public_id' => $staff->public_id,
                        'employee_number' => $staff->employee_number,
                        'full_name' => $staff->full_name,
                        'personnel_category' => $staff->personnel_category,
                        'employment_status' => $staff->employment_status,
                    ],
                );

                return $staff->load(['teacher.primaryEducationUnit', 'employee', 'user']);
            });
        } catch (Throwable $e) {
            if ($newPhotoPath !== null) {
                $this->privateStorageService->deleteIfExists($newPhotoPath);
            }
            throw $e;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(StaffMember $staff, array $data, ?UploadedFile $photo, User $actor): StaffMember
    {
        $newPhotoPath = null;
        if ($photo !== null) {
            $newPhotoPath = $this->storePhoto($photo);
        }

        $oldPhotoPath = null;

        try {
            $updated = DB::transaction(function () use ($staff, $data, $newPhotoPath, $actor, &$oldPhotoPath): StaffMember {
                /** @var StaffMember $locked */
                $locked = StaffMember::query()->whereKey($staff->id)->lockForUpdate()->firstOrFail();

                if (! empty($data['expected_updated_at'])) {
                    $current = $locked->updated_at?->toIso8601String();
                    if ($current !== null && $current !== $data['expected_updated_at']) {
                        throw ValidationException::withMessages([
                            'expected_updated_at' => 'Data guru/pegawai telah diperbarui pengguna lain. Muat ulang halaman sebelum menyimpan.',
                        ]);
                    }
                }

                $oldValues = [
                    'employee_number' => $locked->employee_number,
                    'full_name' => $locked->full_name,
                    'personnel_category' => $locked->personnel_category,
                    'employment_status' => $locked->employment_status,
                    'user_id' => $locked->user_id,
                ];

                if ($newPhotoPath !== null) {
                    $oldPhotoPath = $locked->photo_path;
                }

                $locked->update([
                    'user_id' => ! empty($data['user_id']) ? (int) $data['user_id'] : null,
                    'employee_number' => $this->nullableTrim($data['employee_number'] ?? null),
                    'full_name' => trim((string) $data['full_name']),
                    'gender' => (string) $data['gender'],
                    'birth_place' => $this->nullableTrim($data['birth_place'] ?? null),
                    'birth_date' => ! empty($data['birth_date']) ? $data['birth_date'] : null,
                    'nik' => $this->nullableTrim($data['nik'] ?? null),
                    'phone' => $this->nullableTrim($data['phone'] ?? null),
                    'email' => $this->nullableTrim($data['email'] ?? null),
                    'address' => $this->nullableTrim($data['address'] ?? null),
                    'last_education' => $this->nullableTrim($data['last_education'] ?? null),
                    'major_field' => $this->nullableTrim($data['major_field'] ?? null),
                    'personnel_category' => (string) $data['personnel_category'],
                    'employment_status' => (string) ($data['employment_status'] ?? $locked->employment_status),
                    'join_date' => ! empty($data['join_date']) ? $data['join_date'] : null,
                    'photo_path' => $newPhotoPath ?? $locked->photo_path,
                    'notes' => $this->nullableTrim($data['notes'] ?? null),
                    'updated_by' => $actor->id,
                ]);

                $this->syncExtensions($locked, $data);

                $this->auditLogService->record(
                    event: 'staff_member.updated',
                    module: 'staff',
                    description: "Memperbarui data SDM {$locked->full_name}",
                    actor: $actor,
                    auditableType: StaffMember::class,
                    auditableId: (string) $locked->id,
                    oldValues: $oldValues,
                    newValues: [
                        'employee_number' => $locked->employee_number,
                        'full_name' => $locked->full_name,
                        'personnel_category' => $locked->personnel_category,
                        'employment_status' => $locked->employment_status,
                        'user_id' => $locked->user_id,
                    ],
                );

                return $locked->fresh(['teacher.primaryEducationUnit', 'employee', 'user']);
            });
        } catch (Throwable $e) {
            if ($newPhotoPath !== null) {
                $this->privateStorageService->deleteIfExists($newPhotoPath);
            }
            throw $e;
        }

        if ($oldPhotoPath !== null && $oldPhotoPath !== $newPhotoPath) {
            $this->privateStorageService->deleteIfExists($oldPhotoPath);
        }

        return $updated;
    }

    public function archive(StaffMember $staff, User $actor): void
    {
        DB::transaction(function () use ($staff, $actor): void {
            /** @var StaffMember $locked */
            $locked = StaffMember::query()->whereKey($staff->id)->lockForUpdate()->firstOrFail();

            $locked->update([
                'employment_status' => 'nonaktif',
                'updated_by' => $actor->id,
            ]);
            $locked->delete();

            $this->auditLogService->record(
                event: 'staff_member.archived',
                module: 'staff',
                description: "Mengarsipkan data SDM {$locked->full_name}",
                actor: $actor,
                auditableType: StaffMember::class,
                auditableId: (string) $locked->id,
            );
        });
    }

    public function restore(string $publicId, User $actor): StaffMember
    {
        return DB::transaction(function () use ($publicId, $actor): StaffMember {
            /** @var StaffMember $locked */
            $locked = StaffMember::withTrashed()
                ->where('public_id', $publicId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->trashed()) {
                $locked->restore();
            }

            $locked->update([
                'employment_status' => 'tetap',
                'updated_by' => $actor->id,
            ]);

            $this->auditLogService->record(
                event: 'staff_member.restored',
                module: 'staff',
                description: "Memulihkan arsip data SDM {$locked->full_name}",
                actor: $actor,
                auditableType: StaffMember::class,
                auditableId: (string) $locked->id,
            );

            return $locked->fresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncExtensions(StaffMember $staff, array $data): void
    {
        if ($staff->isTeacher()) {
            $staff->teacher()->updateOrCreate(
                ['staff_member_id' => $staff->id],
                [
                    'primary_education_unit_id' => ! empty($data['primary_education_unit_id'])
                        ? (int) $data['primary_education_unit_id']
                        : null,
                    'nuptk' => $this->nullableTrim($data['nuptk'] ?? null),
                    'teaching_specialty' => $this->nullableTrim($data['teaching_specialty'] ?? null),
                    'certification_status' => $this->nullableTrim($data['certification_status'] ?? null),
                    'is_tahfidz_mentor' => (bool) ($data['is_tahfidz_mentor'] ?? false),
                ],
            );
        } else {
            $staff->teacher()->delete();
        }

        if ($staff->isEmployee()) {
            $staff->employee()->updateOrCreate(
                ['staff_member_id' => $staff->id],
                [
                    'department' => $this->nullableTrim($data['department'] ?? null),
                    'position_title' => $this->nullableTrim($data['position_title'] ?? null),
                    'work_shift' => $this->nullableTrim($data['work_shift'] ?? null),
                ],
            );
        } else {
            $staff->employee()->delete();
        }
    }

    private function storePhoto(UploadedFile $photo): string
    {
        try {
            return $this->privateStorageService->storePrivatePhoto($photo, 'staff/photos', 'staff', 2048);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages([
                'photo' => $e->getMessage(),
            ]);
        }
    }

    private function nullableTrim(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim((string) $value);

        return $trimmed !== '' ? $trimmed : null;
    }
}

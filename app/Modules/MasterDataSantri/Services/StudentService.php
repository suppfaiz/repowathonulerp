<?php

namespace App\Modules\MasterDataSantri\Services;

use App\Modules\CoreSystem\Models\User;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use App\Modules\SystemSettingsAudit\Services\PrivateStorageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Coordinates student master data creation, updates, archival/restoration, private photos, and audit trails.
 */
class StudentService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly PrivateStorageService $privateStorage,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor, ?UploadedFile $photo = null): Student
    {
        $photoPath = null;
        if ($photo !== null) {
            $photoPath = $this->storePhotoSafely($photo);
        }

        try {
            return DB::transaction(function () use ($data, $actor, $photoPath): Student {
                $payload = $this->extractAttributes($data);
                $payload['public_id'] = (string) Str::ulid();
                $payload['photo_path'] = $photoPath;
                $payload['status_changed_at'] = now();
                $payload['created_by'] = $actor->id;
                $payload['updated_by'] = $actor->id;

                $student = Student::query()->create($payload);

                $this->auditLogService->record(
                    event: 'student.created',
                    module: 'students',
                    description: "Mendaftarkan santri {$student->full_name} (NIS: {$student->nis})",
                    actor: $actor,
                    auditableType: Student::class,
                    auditableId: (string) $student->id,
                    newValues: $this->auditSnapshot($student),
                );

                return $student;
            });
        } catch (\Throwable $e) {
            $this->privateStorage->deleteIfExists($photoPath);
            throw $e;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Student $student, array $data, User $actor, ?UploadedFile $photo = null): Student
    {
        $newPhotoPath = null;
        if ($photo !== null) {
            $newPhotoPath = $this->storePhotoSafely($photo);
        }

        try {
            $oldPhotoToDelete = null;

            $updated = DB::transaction(function () use ($student, $data, $actor, $newPhotoPath, &$oldPhotoToDelete): Student {
                /** @var Student $locked */
                $locked = Student::query()->whereKey($student->id)->lockForUpdate()->firstOrFail();

                if (! empty($data['expected_updated_at'])) {
                    $current = $locked->updated_at?->toIso8601String();
                    if ($current !== null && $current !== $data['expected_updated_at']) {
                        throw ValidationException::withMessages([
                            'expected_updated_at' => 'Data santri ini baru saja diperbarui oleh pengguna lain. Muat ulang halaman sebelum menyimpan.',
                        ]);
                    }
                }

                $oldSnapshot = $this->auditSnapshot($locked);
                $payload = $this->extractAttributes($data);
                $payload['updated_by'] = $actor->id;

                if ($locked->status !== $payload['status']) {
                    $payload['status_changed_at'] = now();
                }

                if ($newPhotoPath !== null) {
                    $oldPhotoToDelete = $locked->photo_path;
                    $payload['photo_path'] = $newPhotoPath;
                } elseif (! empty($data['remove_photo'])) {
                    $oldPhotoToDelete = $locked->photo_path;
                    $payload['photo_path'] = null;
                }

                $locked->update($payload);

                if (
                    in_array($locked->status, ['keluar', 'pindah', 'lulus'], true)
                    && class_exists(\App\Modules\ManajemenAkademik\Services\StudentPlacementService::class)
                ) {
                    $closeStatus = $locked->status === 'lulus'
                        ? \App\Modules\ManajemenAkademik\Models\StudentEnrollment::STATUS_GRADUATED
                        : \App\Modules\ManajemenAkademik\Models\StudentEnrollment::STATUS_WITHDRAWN;

                    app(\App\Modules\ManajemenAkademik\Services\StudentPlacementService::class)
                        ->closeActiveEnrollmentsForStudent($locked, $actor, $closeStatus, "Status santri berubah menjadi {$locked->status}");
                }

                if (
                    in_array($locked->status, ['keluar', 'pindah', 'lulus'], true)
                    && class_exists(\App\Modules\ManajemenAsrama\Services\DormitoryService::class)
                ) {
                    app(\App\Modules\ManajemenAsrama\Services\DormitoryService::class)
                        ->closeActivePlacementsForStudent($locked, $actor, "Status santri berubah menjadi {$locked->status}");
                }

                $this->auditLogService->record(
                    event: 'student.updated',
                    module: 'students',
                    description: "Memperbarui data santri {$locked->full_name} (NIS: {$locked->nis})",
                    actor: $actor,
                    auditableType: Student::class,
                    auditableId: (string) $locked->id,
                    oldValues: $oldSnapshot,
                    newValues: $this->auditSnapshot($locked),
                );

                return $locked->fresh();
            });

            if ($oldPhotoToDelete !== null) {
                $this->privateStorage->deleteIfExists($oldPhotoToDelete);
            }

            return $updated;
        } catch (\Throwable $e) {
            $this->privateStorage->deleteIfExists($newPhotoPath);
            throw $e;
        }
    }

    public function archive(Student $student, User $actor): void
    {
        DB::transaction(function () use ($student, $actor): void {
            /** @var Student $locked */
            $locked = Student::query()->whereKey($student->id)->lockForUpdate()->firstOrFail();
            $locked->updated_by = $actor->id;
            $locked->save();

            if (class_exists(\App\Modules\ManajemenAkademik\Services\StudentPlacementService::class)) {
                app(\App\Modules\ManajemenAkademik\Services\StudentPlacementService::class)
                    ->closeActiveEnrollmentsForStudent(
                        $locked,
                        $actor,
                        \App\Modules\ManajemenAkademik\Models\StudentEnrollment::STATUS_WITHDRAWN,
                        'Data santri diarsipkan'
                    );
            }

            $locked->delete();

            $this->auditLogService->record(
                event: 'student.archived',
                module: 'students',
                description: "Mengarsipkan data santri {$locked->full_name} (NIS: {$locked->nis})",
                actor: $actor,
                auditableType: Student::class,
                auditableId: (string) $locked->id,
                oldValues: ['deleted_at' => null, 'status' => $locked->status],
                newValues: ['deleted_at' => now()->toIso8601String()],
            );
        });
    }

    public function restore(string $publicId, User $actor): Student
    {
        return DB::transaction(function () use ($publicId, $actor): Student {
            /** @var Student $locked */
            $locked = Student::withTrashed()->where('public_id', $publicId)->lockForUpdate()->firstOrFail();

            if ($locked->trashed()) {
                $locked->restore();
            }

            $locked->updated_by = $actor->id;
            $locked->save();

            $this->auditLogService->record(
                event: 'student.restored',
                module: 'students',
                description: "Memulihkan arsip santri {$locked->full_name} (NIS: {$locked->nis})",
                actor: $actor,
                auditableType: Student::class,
                auditableId: (string) $locked->id,
                oldValues: ['deleted_at' => 'archived'],
                newValues: ['deleted_at' => null, 'status' => $locked->status],
            );

            return $locked->fresh();
        });
    }

    private function storePhotoSafely(UploadedFile $photo): string
    {
        try {
            return $this->privateStorage->storePrivatePhoto($photo, 'students/photos', 'santri', 2048);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['photo' => $e->getMessage()]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function extractAttributes(array $data): array
    {
        return Arr::only($data, [
            'user_id',
            'education_unit_id',
            'nis',
            'nisn',
            'nik',
            'full_name',
            'nickname',
            'gender',
            'birth_place',
            'birth_date',
            'child_order',
            'siblings_count',
            'blood_type',
            'health_notes',
            'phone',
            'email',
            'address_line',
            'rt_rw',
            'village',
            'district',
            'city',
            'province',
            'postal_code',
            'previous_school_name',
            'previous_school_year',
            'previous_certificate_number',
            'entry_year',
            'entry_date',
            'status',
            'current_class_label',
            'current_dormitory_label',
            'notes',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function auditSnapshot(Student $student): array
    {
        return [
            'public_id' => $student->public_id,
            'nis' => $student->nis,
            'nisn' => $student->nisn,
            'full_name' => $student->full_name,
            'education_unit_id' => $student->education_unit_id,
            'entry_year' => $student->entry_year,
            'status' => $student->status,
            'current_class_label' => $student->current_class_label,
            'current_dormitory_label' => $student->current_dormitory_label,
        ];
    }
}

<?php

namespace App\Modules\PpdbOnline\Services;

use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\PpdbOnline\Models\PpdbApplicant;
use App\Modules\PpdbOnline\Models\PpdbApplicantDocument;
use App\Modules\PpdbOnline\Models\PpdbWave;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use App\Modules\SystemSettingsAudit\Services\PrivateStorageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Handles public PPDB online registrations, MIME-verified private file storage, PIN tracking, and revisions.
 */
class PpdbPublicRegistrationService
{
    public function __construct(
        private readonly PrivateStorageService $privateStorage,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function getCurrentOpenWave(): ?PpdbWave
    {
        return PpdbWave::query()
            ->with('academicYear')
            ->currentlyOpen()
            ->latest('id')
            ->first();
    }

    /** @return array<string, mixed> */
    public function registrationOverview(): array
    {
        $activeWave = $this->getCurrentOpenWave();
        $educationUnits = EducationUnit::query()->active()->get();
        $quotaFull = $activeWave?->remainingQuota() === 0;
        $canRegister = $activeWave && ! $quotaFull && $educationUnits->isNotEmpty();

        return compact('activeWave', 'educationUnits', 'quotaFull', 'canRegister');
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, UploadedFile|null>  $documents
     * @return array{applicant: PpdbApplicant, tracking_pin: string}
     */
    public function submitApplication(array $data, array $documents): array
    {
        $openWave = $this->getCurrentOpenWave();
        if (! $openWave) {
            throw ValidationException::withMessages([
                'wave' => 'Pendaftaran PPDB Online saat ini belum dibuka atau masa gelombang telah berakhir.',
            ]);
        }

        $storedFiles = [];

        try {
            foreach ($documents as $category => $file) {
                if (! $file instanceof UploadedFile) {
                    continue;
                }
                if (! array_key_exists($category, PpdbApplicantDocument::CATEGORIES)) {
                    continue;
                }

                $storedFiles[$category] = $this->storeApplicantFileSafely($category, $file);
            }

            return DB::transaction(function () use ($openWave, $data, $storedFiles): array {
                /** @var PpdbWave $lockedWave */
                $lockedWave = PpdbWave::query()->whereKey($openWave->id)->lockForUpdate()->firstOrFail();

                if (! $lockedWave->isCurrentlyOpen()) {
                    throw ValidationException::withMessages([
                        'wave' => 'Gelombang pendaftaran PPDB sudah ditutup.',
                    ]);
                }

                if ($lockedWave->quota !== null && $lockedWave->remainingQuota() <= 0) {
                    throw ValidationException::withMessages([
                        'wave' => 'Kuota pendaftaran untuk gelombang ini telah terpenuhi.',
                    ]);
                }

                $regNumber = $this->generateUniqueRegistrationNumber($lockedWave);
                $plainPin = $this->generateTrackingPin();

                $applicant = PpdbApplicant::query()->create([
                    'ppdb_wave_id' => $lockedWave->id,
                    'education_unit_id' => (int) $data['education_unit_id'],
                    'registration_number' => $regNumber,
                    'tracking_pin_hash' => Hash::make($plainPin),
                    'full_name' => trim((string) $data['full_name']),
                    'nickname' => isset($data['nickname']) ? trim((string) $data['nickname']) : null,
                    'nik' => isset($data['nik']) && trim((string) $data['nik']) !== '' ? trim((string) $data['nik']) : null,
                    'nisn' => isset($data['nisn']) && trim((string) $data['nisn']) !== '' ? trim((string) $data['nisn']) : null,
                    'gender' => (string) $data['gender'],
                    'birth_place' => trim((string) $data['birth_place']),
                    'birth_date' => $data['birth_date'],
                    'child_order' => isset($data['child_order']) ? (int) $data['child_order'] : null,
                    'siblings_count' => isset($data['siblings_count']) ? (int) $data['siblings_count'] : null,
                    'phone' => isset($data['phone']) ? trim((string) $data['phone']) : null,
                    'email' => isset($data['email']) ? trim((string) $data['email']) : null,
                    'address_line' => trim((string) $data['address_line']),
                    'rt_rw' => isset($data['rt_rw']) ? trim((string) $data['rt_rw']) : null,
                    'village' => isset($data['village']) ? trim((string) $data['village']) : null,
                    'district' => isset($data['district']) ? trim((string) $data['district']) : null,
                    'city' => trim((string) $data['city']),
                    'province' => trim((string) $data['province']),
                    'postal_code' => isset($data['postal_code']) ? trim((string) $data['postal_code']) : null,
                    'previous_school_name' => isset($data['previous_school_name']) ? trim((string) $data['previous_school_name']) : null,
                    'previous_school_year' => isset($data['previous_school_year']) ? (int) $data['previous_school_year'] : null,
                    'guardian_name' => trim((string) $data['guardian_name']),
                    'guardian_relationship' => (string) ($data['guardian_relationship'] ?? 'ayah'),
                    'guardian_nik' => isset($data['guardian_nik']) && trim((string) $data['guardian_nik']) !== '' ? trim((string) $data['guardian_nik']) : null,
                    'guardian_phone' => trim((string) $data['guardian_phone']),
                    'guardian_email' => isset($data['guardian_email']) ? trim((string) $data['guardian_email']) : null,
                    'guardian_occupation' => isset($data['guardian_occupation']) ? trim((string) $data['guardian_occupation']) : null,
                    'guardian_address_line' => isset($data['guardian_address_line']) ? trim((string) $data['guardian_address_line']) : null,
                    'status' => PpdbApplicant::STATUS_PENDING,
                    'submitted_at' => now(),
                ]);

                foreach ($storedFiles as $category => $meta) {
                    PpdbApplicantDocument::query()->create([
                        'ppdb_applicant_id' => $applicant->id,
                        'category' => $category,
                        'title' => PpdbApplicantDocument::CATEGORIES[$category] ?? strtoupper($category),
                        'file_path' => $meta['path'],
                        'original_filename' => $meta['original_filename'],
                        'mime_type' => $meta['mime_type'],
                        'file_size_bytes' => $meta['size'],
                        'verification_status' => 'pending',
                    ]);
                }

                $this->auditLogService->record(
                    event: 'ppdb.applicant_submitted',
                    module: 'ppdb',
                    description: "Pendaftaran baru PPDB {$regNumber} atas nama {$applicant->full_name}",
                    auditableType: PpdbApplicant::class,
                    auditableId: (string) $applicant->id,
                    newValues: ['registration_number' => $regNumber, 'education_unit_id' => $applicant->education_unit_id],
                );

                return [
                    'applicant' => $applicant->load(['wave', 'educationUnit', 'documents']),
                    'tracking_pin' => $plainPin,
                ];
            });
        } catch (\Throwable $e) {
            foreach ($storedFiles as $meta) {
                $this->privateStorage->deleteIfExists($meta['path']);
            }
            throw $e;
        }
    }

    /**
     * @return array{path: string, mime_type: string, size: int, original_filename: string}
     */
    private function storeApplicantFileSafely(string $category, UploadedFile $file): array
    {
        try {
            if ($category === 'pas_foto') {
                $path = $this->privateStorage->storePrivatePhoto($file, 'ppdb/documents/photos', 'ppdb-foto', 2048);

                return [
                    'path' => $path,
                    'mime_type' => $file->getMimeType() ?: 'image/jpeg',
                    'size' => (int) $file->getSize(),
                    'original_filename' => basename((string) $file->getClientOriginalName()),
                ];
            }

            return $this->privateStorage->storePrivateDocument($file, 'ppdb/documents', 'ppdb-doc', 5120);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages([
                "documents.{$category}" => $e->getMessage(),
            ]);
        }
    }

    private function generateUniqueRegistrationNumber(PpdbWave $wave): string
    {
        $year = date('Y');
        $prefix = "PPDB-{$year}-";
        $seq = PpdbApplicant::withTrashed()->count() + 1;

        do {
            $candidate = sprintf('%s%05d', $prefix, $seq);
            $seq++;
        } while (PpdbApplicant::withTrashed()->where('registration_number', $candidate)->exists());

        return $candidate;
    }

    private function generateTrackingPin(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $pin = '';
        for ($i = 0; $i < 6; $i++) {
            $pin .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $pin;
    }

    public function verifyTrackingCredentials(string $registrationNumber, string $trackingPin): ?PpdbApplicant
    {
        $cleanReg = strtoupper(trim($registrationNumber));
        $cleanPin = strtoupper(trim($trackingPin));

        if ($cleanReg === '' || $cleanPin === '') {
            return null;
        }

        $applicant = PpdbApplicant::query()
            ->with(['wave', 'educationUnit', 'documents'])
            ->where('registration_number', $cleanReg)
            ->first();

        if (! $applicant || ! Hash::check($cleanPin, $applicant->tracking_pin_hash)) {
            return null;
        }

        return $applicant;
    }

    /**
     * @param  array<string, UploadedFile|null>  $documents
     */
    public function reuploadRevisionDocuments(PpdbApplicant $applicant, array $documents): PpdbApplicant
    {
        if ($applicant->status !== PpdbApplicant::STATUS_NEEDS_REVISION) {
            throw ValidationException::withMessages([
                'documents' => 'Unggah perbaikan berkas hanya diperbolehkan apabila panitia menetapkan status Perlu Perbaikan Berkas.',
            ]);
        }

        $storedFiles = [];
        $oldPathsToDelete = [];

        try {
            foreach ($documents as $category => $file) {
                if (! $file instanceof UploadedFile || ! array_key_exists($category, PpdbApplicantDocument::CATEGORIES)) {
                    continue;
                }
                $storedFiles[$category] = $this->storeApplicantFileSafely($category, $file);
            }

            if ($storedFiles === []) {
                throw ValidationException::withMessages([
                    'documents' => 'Pilih minimal satu berkas perbaikan untuk diunggah.',
                ]);
            }

            $updated = DB::transaction(function () use ($applicant, $storedFiles, &$oldPathsToDelete): PpdbApplicant {
                /** @var PpdbApplicant $locked */
                $locked = PpdbApplicant::query()->whereKey($applicant->id)->lockForUpdate()->firstOrFail();

                if ($locked->status !== PpdbApplicant::STATUS_NEEDS_REVISION) {
                    throw ValidationException::withMessages([
                        'documents' => 'Status pendaftaran tidak lagi berada pada tahap Perlu Perbaikan Berkas.',
                    ]);
                }

                foreach ($storedFiles as $category => $meta) {
                    $existing = PpdbApplicantDocument::query()
                        ->where('ppdb_applicant_id', $locked->id)
                        ->where('category', $category)
                        ->first();

                    if ($existing) {
                        $oldPathsToDelete[] = $existing->file_path;
                        $existing->update([
                            'file_path' => $meta['path'],
                            'original_filename' => $meta['original_filename'],
                            'mime_type' => $meta['mime_type'],
                            'file_size_bytes' => $meta['size'],
                            'verification_status' => 'pending',
                            'verification_notes' => null,
                            'verified_by' => null,
                            'verified_at' => null,
                        ]);
                    } else {
                        PpdbApplicantDocument::query()->create([
                            'ppdb_applicant_id' => $locked->id,
                            'category' => $category,
                            'title' => PpdbApplicantDocument::CATEGORIES[$category] ?? strtoupper($category),
                            'file_path' => $meta['path'],
                            'original_filename' => $meta['original_filename'],
                            'mime_type' => $meta['mime_type'],
                            'file_size_bytes' => $meta['size'],
                            'verification_status' => 'pending',
                        ]);
                    }
                }

                $locked->update([
                    'status' => PpdbApplicant::STATUS_PENDING,
                ]);

                $this->auditLogService->record(
                    event: 'ppdb.applicant_documents_reuploaded',
                    module: 'ppdb',
                    description: "Pendaftar {$locked->registration_number} mengunggah ulang berkas perbaikan",
                    auditableType: PpdbApplicant::class,
                    auditableId: (string) $locked->id,
                    newValues: ['categories' => array_keys($storedFiles)],
                );

                return $locked->fresh(['wave', 'educationUnit', 'documents']);
            });

            foreach ($oldPathsToDelete as $oldPath) {
                $this->privateStorage->deleteIfExists($oldPath);
            }

            return $updated;
        } catch (\Throwable $e) {
            foreach ($storedFiles as $meta) {
                $this->privateStorage->deleteIfExists($meta['path']);
            }
            throw $e;
        }
    }
}

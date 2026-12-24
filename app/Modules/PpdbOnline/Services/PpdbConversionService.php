<?php

namespace App\Modules\PpdbOnline\Services;

use App\Modules\CoreSystem\Models\User;
use App\Modules\MasterDataSantri\Models\Guardian;
use App\Modules\MasterDataSantri\Models\PersonDocument;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\PpdbOnline\Models\PpdbApplicant;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use App\Modules\SystemSettingsAudit\Services\DocumentVault;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Atomically converts accepted PPDB applicants into Phase 2 Student, Guardian, and PersonDocument records without duplicates.
 */
class PpdbConversionService
{
    public function __construct(
        private readonly DocumentVault $vault,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function convertSingle(PpdbApplicant $applicant, User $actor): Student
    {
        $copiedPaths = [];

        try {
            return DB::transaction(function () use ($applicant, $actor, &$copiedPaths): Student {
                /** @var PpdbApplicant $locked */
                $locked = PpdbApplicant::query()
                    ->with(['wave.academicYear', 'educationUnit', 'documents'])
                    ->whereKey($applicant->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($locked->isConverted()) {
                    throw ValidationException::withMessages([
                        'conversion' => 'Pendaftar ini sudah pernah dikonversi menjadi Santri dan tidak dapat dikonversi ulang.',
                    ]);
                }

                if ($locked->status !== PpdbApplicant::STATUS_ACCEPTED) {
                    throw ValidationException::withMessages([
                        'conversion' => "Hanya pendaftar berstatus Diterima yang dapat dikonversi (status saat ini: {$locked->statusLabel()}).",
                    ]);
                }

                if (! empty($locked->nik) && Student::withTrashed()->where('nik', $locked->nik)->exists()) {
                    throw ValidationException::withMessages([
                        'conversion' => "Terdeteksi duplikasi NIK ({$locked->nik}): calon santri sudah terdaftar pada Master Data Santri.",
                    ]);
                }

                $entryYear = (int) ($locked->wave?->academicYear?->start_date?->year ?? date('Y'));
                $nis = $this->generateUniqueNis($entryYear, (int) $locked->education_unit_id);

                $photoPath = null;
                $photoDoc = $locked->documents->firstWhere('category', 'pas_foto');
                if ($photoDoc && Storage::disk('local')->exists($photoDoc->file_path)) {
                    $ext = pathinfo($photoDoc->file_path, PATHINFO_EXTENSION) ?: 'jpg';
                    $targetPhoto = 'students/photos/ppdb-'.strtolower((string) Str::ulid()).'-sealed.'.$ext;
                    $this->vault->copy($photoDoc->file_path, $targetPhoto);
                    $copiedPaths[] = $targetPhoto;
                    $photoPath = $targetPhoto;
                }

                $student = Student::query()->create([
                    'education_unit_id' => $locked->education_unit_id,
                    'nis' => $nis,
                    'nisn' => $locked->nisn,
                    'nik' => $locked->nik,
                    'full_name' => $locked->full_name,
                    'nickname' => $locked->nickname,
                    'gender' => $locked->gender,
                    'birth_place' => $locked->birth_place,
                    'birth_date' => $locked->birth_date,
                    'child_order' => $locked->child_order,
                    'siblings_count' => $locked->siblings_count,
                    'phone' => $locked->phone,
                    'email' => $locked->email,
                    'address_line' => $locked->address_line,
                    'rt_rw' => $locked->rt_rw,
                    'village' => $locked->village,
                    'district' => $locked->district,
                    'city' => $locked->city,
                    'province' => $locked->province,
                    'postal_code' => $locked->postal_code,
                    'previous_school_name' => $locked->previous_school_name,
                    'previous_school_year' => $locked->previous_school_year,
                    'entry_year' => $entryYear,
                    'entry_date' => now()->toDateString(),
                    'status' => 'aktif',
                    'status_changed_at' => now(),
                    'photo_path' => $photoPath,
                    'notes' => "Konversi PPDB Online {$locked->registration_number}",
                    'created_by' => $actor->id,
                    'updated_by' => $actor->id,
                ]);

                $guardian = $this->resolveOrCreateGuardian($locked, $actor);

                $student->guardians()->syncWithoutDetaching([
                    $guardian->id => [
                        'relationship_type' => $locked->guardian_relationship ?: 'ayah',
                        'is_primary_contact' => true,
                        'is_financial_responsible' => true,
                        'lives_with_guardian' => true,
                    ],
                ]);

                foreach ($locked->documents as $doc) {
                    if ($doc->category === 'pas_foto' || ! Storage::disk('local')->exists($doc->file_path)) {
                        continue;
                    }

                    $mappedCategory = array_key_exists($doc->category, PersonDocument::CATEGORIES)
                        ? $doc->category
                        : 'lainnya';

                    $ext = pathinfo($doc->file_path, PATHINFO_EXTENSION) ?: 'pdf';
                    $targetDocPath = 'documents/ppdb-conv-'.strtolower((string) Str::ulid()).'-sealed.'.$ext;
                    $this->vault->copy($doc->file_path, $targetDocPath);
                    $copiedPaths[] = $targetDocPath;

                    PersonDocument::query()->create([
                        'documentable_type' => Student::class,
                        'documentable_id' => $student->id,
                        'category' => $mappedCategory,
                        'title' => $doc->title,
                        'file_path' => $targetDocPath,
                        'original_filename' => $doc->original_filename,
                        'mime_type' => $doc->mime_type,
                        'file_size_bytes' => $doc->file_size_bytes,
                        'is_guardian_visible' => true,
                        'uploaded_by' => $actor->id,
                    ]);
                }

                $locked->update([
                    'converted_student_id' => $student->id,
                    'converted_by' => $actor->id,
                    'converted_at' => now(),
                ]);

                $this->auditLogService->record(
                    event: 'ppdb.applicant_converted',
                    module: 'ppdb',
                    description: "Mengonversi pendaftar PPDB {$locked->registration_number} ({$locked->full_name}) menjadi Santri NIS {$student->nis}",
                    actor: $actor,
                    auditableType: PpdbApplicant::class,
                    auditableId: (string) $locked->id,
                    newValues: [
                        'student_id' => $student->id,
                        'nis' => $student->nis,
                        'guardian_id' => $guardian->id,
                    ],
                );

                return $student->fresh(['guardians', 'documents', 'educationUnit']);
            });
        } catch (\Throwable $e) {
            foreach ($copiedPaths as $path) {
                if (Storage::disk('local')->exists($path)) {
                    Storage::disk('local')->delete($path);
                }
            }
            throw $e;
        }
    }

    /**
     * @param  list<string>  $applicantPublicIds
     * @return array{converted: int, failed: list<string>}
     */
    public function convertBatch(array $applicantPublicIds, User $actor): array
    {
        if ($applicantPublicIds === []) {
            throw ValidationException::withMessages([
                'applicant_public_ids' => 'Pilih minimal satu pendaftar berstatus Diterima untuk dikonversi.',
            ]);
        }

        $applicants = PpdbApplicant::query()
            ->whereIn('public_id', $applicantPublicIds)
            ->orderBy('id')
            ->get();

        $converted = 0;
        $failed = [];

        foreach ($applicants as $applicant) {
            try {
                $this->convertSingle($applicant, $actor);
                $converted++;
            } catch (ValidationException $e) {
                $firstMsg = collect($e->errors())->flatten()->first() ?: 'Gagal konversi.';
                $failed[] = "{$applicant->registration_number}: {$firstMsg}";
            }
        }

        return [
            'converted' => $converted,
            'failed' => $failed,
        ];
    }

    private function resolveOrCreateGuardian(PpdbApplicant $applicant, User $actor): Guardian
    {
        $existing = null;

        if (! empty($applicant->guardian_nik)) {
            $existing = Guardian::query()->where('nik', trim((string) $applicant->guardian_nik))->first();
        }

        if (! $existing && ! empty($applicant->guardian_phone)) {
            $existing = Guardian::query()->where('phone', trim((string) $applicant->guardian_phone))->first();
        }

        if ($existing) {
            return $existing;
        }

        return Guardian::query()->create([
            'full_name' => $applicant->guardian_name,
            'nik' => $applicant->guardian_nik,
            'phone' => $applicant->guardian_phone,
            'email' => $applicant->guardian_email,
            'occupation' => $applicant->guardian_occupation,
            'address_line' => Str::limit($applicant->guardian_address_line ?: $applicant->address_line, 255, ''),
            'city' => $applicant->city,
            'province' => $applicant->province,
            'is_active' => true,
            'notes' => "Dibuat otomatis dari konversi PPDB {$applicant->registration_number}",
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ]);
    }

    private function generateUniqueNis(int $entryYear, int $educationUnitId): string
    {
        $seq = Student::withTrashed()->where('entry_year', $entryYear)->count() + 1;

        do {
            $candidate = sprintf('%04d%02d%04d', $entryYear, $educationUnitId, $seq);
            $seq++;
        } while (Student::withTrashed()->where('nis', $candidate)->exists());

        return $candidate;
    }
}

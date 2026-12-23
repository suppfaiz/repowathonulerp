<?php

namespace App\Modules\MasterDataSantri\Services;

use App\Modules\CoreSystem\Models\User;
use App\Modules\MasterDataSantri\Models\PersonDocument;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use App\Modules\SystemSettingsAudit\Services\PrivateStorageService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Throwable;

/**
 * Handles private administrative document persistence, audit logging, and safe cleanup.
 */
class PersonDocumentService
{
    public function __construct(
        private readonly PrivateStorageService $privateStorageService,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function upload(Model $owner, array $data, UploadedFile $file, User $actor): PersonDocument
    {
        try {
            $stored = $this->privateStorageService->storePrivateDocument($file, 'documents', 'doc', 5120);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages([
                'document_file' => $e->getMessage(),
            ]);
        }

        try {
            return DB::transaction(function () use ($owner, $data, $stored, $actor): PersonDocument {
                $document = PersonDocument::query()->create([
                    'public_id' => (string) Str::ulid(),
                    'documentable_type' => $owner::class,
                    'documentable_id' => $owner->getKey(),
                    'category' => (string) $data['category'],
                    'title' => trim((string) $data['title']),
                    'document_number' => isset($data['document_number']) && $data['document_number'] !== ''
                        ? trim((string) $data['document_number'])
                        : null,
                    'file_path' => $stored['path'],
                    'original_filename' => $stored['original_filename'],
                    'mime_type' => $stored['mime_type'],
                    'file_size_bytes' => $stored['size'],
                    'is_guardian_visible' => (bool) ($data['is_guardian_visible'] ?? false),
                    'issued_at' => $data['issued_at'] ?? null,
                    'expires_at' => $data['expires_at'] ?? null,
                    'uploaded_by' => $actor->id,
                ]);

                $this->auditLogService->record(
                    event: 'person_document.uploaded',
                    module: 'documents',
                    description: "Mengunggah dokumen {$document->title} ({$document->category})",
                    actor: $actor,
                    auditableType: PersonDocument::class,
                    auditableId: (string) $document->id,
                    newValues: [
                        'owner_type' => $owner::class,
                        'owner_id' => $owner->getKey(),
                        'category' => $document->category,
                        'title' => $document->title,
                        'is_guardian_visible' => $document->is_guardian_visible,
                    ],
                );

                return $document;
            });
        } catch (Throwable $e) {
            $this->privateStorageService->deleteIfExists($stored['path']);
            throw $e;
        }
    }

    public function recordDownload(PersonDocument $document, User $actor): void
    {
        $this->auditLogService->record(
            event: 'person_document.downloaded',
            module: 'documents',
            description: "Mengunduh dokumen privat {$document->title}",
            actor: $actor,
            auditableType: PersonDocument::class,
            auditableId: (string) $document->id,
            newValues: [
                'category' => $document->category,
                'owner_type' => $document->documentable_type,
                'owner_id' => $document->documentable_id,
            ],
        );
    }

    public function delete(PersonDocument $document, User $actor): void
    {
        $filePath = $document->file_path;

        DB::transaction(function () use ($document, $actor): void {
            $snapshot = [
                'category' => $document->category,
                'title' => $document->title,
                'owner_type' => $document->documentable_type,
                'owner_id' => $document->documentable_id,
            ];
            $id = (string) $document->id;

            $document->delete();

            $this->auditLogService->record(
                event: 'person_document.deleted',
                module: 'documents',
                description: "Menghapus dokumen {$snapshot['title']}",
                actor: $actor,
                auditableType: PersonDocument::class,
                auditableId: $id,
                oldValues: $snapshot,
            );
        });

        $this->privateStorageService->deleteIfExists($filePath);
    }
}

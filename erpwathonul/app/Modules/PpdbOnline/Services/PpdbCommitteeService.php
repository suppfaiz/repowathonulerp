<?php

namespace App\Modules\PpdbOnline\Services;

use App\Modules\CoreSystem\Models\User;
use App\Modules\PpdbOnline\Models\PpdbApplicant;
use App\Modules\PpdbOnline\Services\Concerns\ChecksConcurrency;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Handles PPDB committee document verification, selection decisions, concurrency checks, and audit logs.
 */
class PpdbCommitteeService
{
    use ChecksConcurrency;

    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateStatus(PpdbApplicant $applicant, array $data, User $actor): PpdbApplicant
    {
        return DB::transaction(function () use ($applicant, $data, $actor): PpdbApplicant {
            /** @var PpdbApplicant $locked */
            $locked = PpdbApplicant::query()->with('documents')->whereKey($applicant->id)->lockForUpdate()->firstOrFail();

            $this->assertFreshTimestamp($locked, $data['expected_updated_at'] ?? null, 'Data pendaftar PPDB');

            if ($locked->isConverted()) {
                throw ValidationException::withMessages([
                    'status' => 'Pendaftar ini sudah dikonversi ke Master Data Santri dan tidak dapat diubah statusnya.',
                ]);
            }

            $oldStatus = $locked->status;
            $newStatus = (string) $data['status'];

            $locked->update([
                'status' => $newStatus,
                'review_notes' => isset($data['review_notes']) ? trim((string) $data['review_notes']) : $locked->review_notes,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
            ]);

            $docDecisions = $data['document_decisions'] ?? [];
            if (is_array($docDecisions)) {
                foreach ($locked->documents as $doc) {
                    if (isset($docDecisions[$doc->public_id])) {
                        $doc->update([
                            'verification_status' => (string) $docDecisions[$doc->public_id],
                            'verified_by' => $actor->id,
                            'verified_at' => now(),
                        ]);
                    }
                }
            }

            $this->auditLogService->record(
                event: 'ppdb.applicant_status_updated',
                module: 'ppdb',
                description: "Mengubah status PPDB {$locked->registration_number} ({$locked->full_name}) dari {$oldStatus} -> {$newStatus}",
                actor: $actor,
                auditableType: PpdbApplicant::class,
                auditableId: (string) $locked->id,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => $newStatus, 'review_notes' => $locked->review_notes],
            );

            return $locked->fresh(['wave', 'educationUnit', 'documents', 'reviewer']);
        });
    }
}

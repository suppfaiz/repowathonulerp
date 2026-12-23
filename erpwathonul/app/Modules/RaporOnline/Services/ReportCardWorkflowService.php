<?php

namespace App\Modules\RaporOnline\Services;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\Classroom;
use App\Modules\ManajemenAkademik\Models\Semester;
use App\Modules\ManajemenAkademik\Models\StudentEnrollment;
use App\Modules\ManajemenAkademik\Models\TeachingAssignment;
use App\Modules\RaporOnline\Models\ReportCard;
use App\Modules\RaporOnline\Models\SubjectScore;
use App\Modules\RaporOnline\Services\Concerns\ChecksConcurrency;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Enforces the 5-stage report card lifecycle, homeroom metadata updates, bulk transitions, and QR token minting.
 */
class ReportCardWorkflowService
{
    use ChecksConcurrency;

    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly GradeEntryService $gradeEntryService,
    ) {
    }

    public function ensureClassroomReportCardsInitialized(Classroom $classroom, Semester $semester, User $actor): int
    {
        $enrollments = StudentEnrollment::query()
            ->where('classroom_id', $classroom->id)
            ->where('academic_year_id', $classroom->academic_year_id)
            ->where('status', StudentEnrollment::STATUS_ACTIVE)
            ->get();

        $created = 0;
        foreach ($enrollments as $enrollment) {
            $card = ReportCard::query()->firstOrCreate(
                [
                    'student_enrollment_id' => $enrollment->id,
                    'semester_id' => $semester->id,
                ],
                [
                    'student_id' => $enrollment->student_id,
                    'academic_year_id' => $classroom->academic_year_id,
                    'education_unit_id' => $classroom->education_unit_id,
                    'classroom_id' => $classroom->id,
                    'status' => ReportCard::STATUS_DRAFT,
                    'created_by' => $actor->id,
                    'updated_by' => $actor->id,
                ]
            );

            if ($card->wasRecentlyCreated) {
                $created++;
            }
        }

        return $created;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateHomeroomSummary(ReportCard $reportCard, array $data, User $actor): ReportCard
    {
        return DB::transaction(function () use ($reportCard, $data, $actor): ReportCard {
            /** @var ReportCard $locked */
            $locked = ReportCard::query()->with('student')->whereKey($reportCard->id)->lockForUpdate()->firstOrFail();

            $this->assertFreshTimestamp($locked, $data['expected_updated_at'] ?? null, 'Rapor santri');

            if ($locked->isLocked()) {
                throw ValidationException::withMessages([
                    'status' => 'Rapor sudah difinalisasi dan terkunci. Perubahan catatan/kehadiran tidak diperbolehkan melalui formulir reguler.',
                ]);
            }

            if ($locked->status === ReportCard::STATUS_APPROVED) {
                throw ValidationException::withMessages([
                    'status' => 'Rapor sudah disetujui pimpinan. Kembalikan ke draf terlebih dahulu jika Wali Kelas masih perlu mengubah catatan.',
                ]);
            }

            $oldValues = $locked->only(['sick_days', 'excused_days', 'unexcused_days', 'conduct_grade', 'conduct_notes', 'homeroom_notes']);

            $locked->update([
                'sick_days' => (int) $data['sick_days'],
                'excused_days' => (int) $data['excused_days'],
                'unexcused_days' => (int) $data['unexcused_days'],
                'conduct_grade' => isset($data['conduct_grade']) ? trim((string) $data['conduct_grade']) : null,
                'conduct_notes' => isset($data['conduct_notes']) ? trim((string) $data['conduct_notes']) : null,
                'homeroom_notes' => isset($data['homeroom_notes']) ? trim((string) $data['homeroom_notes']) : null,
                'final_average' => $this->gradeEntryService->recomputeReportCardAverage($locked->id),
                'updated_by' => $actor->id,
            ]);

            $this->auditLogService->record(
                event: 'report_card.homeroom_updated',
                module: 'report-cards',
                description: "Memperbarui absensi & catatan wali kelas pada rapor {$locked->student?->full_name}",
                actor: $actor,
                auditableType: ReportCard::class,
                auditableId: (string) $locked->id,
                oldValues: $oldValues,
                newValues: $locked->only(['sick_days', 'excused_days', 'unexcused_days', 'conduct_grade', 'conduct_notes', 'homeroom_notes']),
            );

            return $locked->fresh();
        });
    }

    public function verify(ReportCard $reportCard, User $actor, ?string $expectedUpdatedAt = null): ReportCard
    {
        return DB::transaction(function () use ($reportCard, $actor, $expectedUpdatedAt): ReportCard {
            /** @var ReportCard $locked */
            $locked = ReportCard::query()->with('student')->whereKey($reportCard->id)->lockForUpdate()->firstOrFail();

            $this->assertFreshTimestamp($locked, $expectedUpdatedAt, 'Rapor santri');

            if ($locked->status !== ReportCard::STATUS_DRAFT) {
                throw ValidationException::withMessages([
                    'status' => "Rapor hanya dapat diverifikasi Wali Kelas saat berstatus Draft Nilai (status saat ini: {$locked->statusLabel()}).",
                ]);
            }

            $locked->update([
                'status' => ReportCard::STATUS_VERIFIED,
                'final_average' => $this->gradeEntryService->recomputeReportCardAverage($locked->id),
                'verified_by' => $actor->id,
                'verified_at' => now(),
                'updated_by' => $actor->id,
            ]);

            $this->auditLogService->record(
                event: 'report_card.verified',
                module: 'report-cards',
                description: "Memverifikasi rapor {$locked->student?->full_name} (Draft Nilai -> Verifikasi Wali Kelas)",
                actor: $actor,
                auditableType: ReportCard::class,
                auditableId: (string) $locked->id,
                oldValues: ['status' => ReportCard::STATUS_DRAFT],
                newValues: ['status' => ReportCard::STATUS_VERIFIED],
            );

            return $locked->fresh();
        });
    }

    public function returnToDraft(ReportCard $reportCard, User $actor, ?string $expectedUpdatedAt = null): ReportCard
    {
        return DB::transaction(function () use ($reportCard, $actor, $expectedUpdatedAt): ReportCard {
            /** @var ReportCard $locked */
            $locked = ReportCard::query()->with('student')->whereKey($reportCard->id)->lockForUpdate()->firstOrFail();

            $this->assertFreshTimestamp($locked, $expectedUpdatedAt, 'Rapor santri');

            if (! in_array($locked->status, [ReportCard::STATUS_VERIFIED, ReportCard::STATUS_APPROVED], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya rapor berstatus Verifikasi Wali Kelas atau Persetujuan Pimpinan yang dapat dikembalikan ke Draft Nilai.',
                ]);
            }

            $oldStatus = $locked->status;

            $locked->update([
                'status' => ReportCard::STATUS_DRAFT,
                'verified_by' => null,
                'verified_at' => null,
                'approved_by' => null,
                'approved_at' => null,
                'updated_by' => $actor->id,
            ]);

            $this->auditLogService->record(
                event: 'report_card.returned_to_draft',
                module: 'report-cards',
                description: "Mengembalikan rapor {$locked->student?->full_name} ke status Draft Nilai",
                actor: $actor,
                auditableType: ReportCard::class,
                auditableId: (string) $locked->id,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => ReportCard::STATUS_DRAFT],
            );

            return $locked->fresh();
        });
    }

    public function approve(ReportCard $reportCard, User $actor, ?string $expectedUpdatedAt = null): ReportCard
    {
        return DB::transaction(function () use ($reportCard, $actor, $expectedUpdatedAt): ReportCard {
            /** @var ReportCard $locked */
            $locked = ReportCard::query()->with('student')->whereKey($reportCard->id)->lockForUpdate()->firstOrFail();

            $this->assertFreshTimestamp($locked, $expectedUpdatedAt, 'Rapor santri');

            if ($locked->status !== ReportCard::STATUS_VERIFIED) {
                throw ValidationException::withMessages([
                    'status' => "Rapor harus melalui tahap Verifikasi Wali Kelas sebelum disetujui pimpinan (status saat ini: {$locked->statusLabel()}).",
                ]);
            }

            $locked->update([
                'status' => ReportCard::STATUS_APPROVED,
                'approved_by' => $actor->id,
                'approved_at' => now(),
                'updated_by' => $actor->id,
            ]);

            $this->auditLogService->record(
                event: 'report_card.approved',
                module: 'report-cards',
                description: "Menyetujui rapor {$locked->student?->full_name} (Verifikasi Wali Kelas -> Persetujuan Pimpinan)",
                actor: $actor,
                auditableType: ReportCard::class,
                auditableId: (string) $locked->id,
                oldValues: ['status' => ReportCard::STATUS_VERIFIED],
                newValues: ['status' => ReportCard::STATUS_APPROVED],
            );

            return $locked->fresh();
        });
    }

    public function finalize(ReportCard $reportCard, User $actor, ?string $expectedUpdatedAt = null): ReportCard
    {
        return DB::transaction(function () use ($reportCard, $actor, $expectedUpdatedAt): ReportCard {
            /** @var ReportCard $locked */
            $locked = ReportCard::query()
                ->with(['student', 'educationUnit', 'academicYear', 'semester'])
                ->whereKey($reportCard->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertFreshTimestamp($locked, $expectedUpdatedAt, 'Rapor santri');

            if ($locked->status !== ReportCard::STATUS_APPROVED) {
                throw ValidationException::withMessages([
                    'status' => "Rapor hanya dapat difinalisasi setelah disetujui oleh Kepala Sekolah/Pengasuh (status saat ini: {$locked->statusLabel()}).",
                ]);
            }

            $docNumber = $locked->document_number ?: $this->generateDocumentNumber($locked);
            $token = $locked->verification_token ?: $this->generateVerificationToken();

            $locked->update([
                'status' => ReportCard::STATUS_FINALIZED,
                'document_number' => $docNumber,
                'verification_token' => $token,
                'final_average' => $this->gradeEntryService->recomputeReportCardAverage($locked->id),
                'finalized_by' => $actor->id,
                'finalized_at' => now(),
                'updated_by' => $actor->id,
            ]);

            $this->auditLogService->record(
                event: 'report_card.finalized',
                module: 'report-cards',
                description: "Memfinalisasi dan mengunci rapor {$locked->student?->full_name} ({$docNumber})",
                actor: $actor,
                auditableType: ReportCard::class,
                auditableId: (string) $locked->id,
                oldValues: ['status' => ReportCard::STATUS_APPROVED],
                newValues: [
                    'status' => ReportCard::STATUS_FINALIZED,
                    'document_number' => $docNumber,
                ],
            );

            return $locked->fresh();
        });
    }

    public function publish(ReportCard $reportCard, User $actor, ?string $expectedUpdatedAt = null): ReportCard
    {
        return DB::transaction(function () use ($reportCard, $actor, $expectedUpdatedAt): ReportCard {
            /** @var ReportCard $locked */
            $locked = ReportCard::query()->with('student')->whereKey($reportCard->id)->lockForUpdate()->firstOrFail();

            $this->assertFreshTimestamp($locked, $expectedUpdatedAt, 'Rapor santri');

            if ($locked->status !== ReportCard::STATUS_FINALIZED) {
                throw ValidationException::withMessages([
                    'status' => "Hanya rapor berstatus Finalisasi yang dapat dipublikasikan ke Portal Santri & Wali (status saat ini: {$locked->statusLabel()}).",
                ]);
            }

            $locked->update([
                'status' => ReportCard::STATUS_PUBLISHED,
                'published_by' => $actor->id,
                'published_at' => now(),
                'updated_by' => $actor->id,
            ]);

            $this->auditLogService->record(
                event: 'report_card.published',
                module: 'report-cards',
                description: "Mempublikasikan rapor {$locked->student?->full_name} ({$locked->document_number}) ke Portal Wali Santri",
                actor: $actor,
                auditableType: ReportCard::class,
                auditableId: (string) $locked->id,
                oldValues: ['status' => ReportCard::STATUS_FINALIZED],
                newValues: ['status' => ReportCard::STATUS_PUBLISHED],
            );

            return $locked->fresh();
        });
    }

    public function bulkTransitionClassroom(Classroom $classroom, Semester $semester, string $action, User $actor): int
    {
        $this->ensureClassroomReportCardsInitialized($classroom, $semester, $actor);

        $expectedCurrentStatus = match ($action) {
            'verify' => ReportCard::STATUS_DRAFT,
            'approve' => ReportCard::STATUS_VERIFIED,
            'finalize' => ReportCard::STATUS_APPROVED,
            'publish' => ReportCard::STATUS_FINALIZED,
            default => throw new \InvalidArgumentException("Unsupported bulk workflow action [{$action}]."),
        };

        $cards = ReportCard::query()
            ->where('classroom_id', $classroom->id)
            ->where('semester_id', $semester->id)
            ->where('status', $expectedCurrentStatus)
            ->get();

        if ($cards->isEmpty()) {
            throw ValidationException::withMessages([
                'status' => 'Tidak ada rapor di rombel ini yang siap diproses pada tahap tersebut.',
            ]);
        }

        $processed = 0;
        foreach ($cards as $card) {
            match ($action) {
                'verify' => $this->verify($card, $actor),
                'approve' => $this->approve($card, $actor),
                'finalize' => $this->finalize($card, $actor),
                'publish' => $this->publish($card, $actor),
            };
            $processed++;
        }

        return $processed;
    }

    /**
     * @return array{assigned_count: int, recorded_count: int, submitted_count: int, missing_subjects: list<string>}
     */
    public function getSubjectCompleteness(ReportCard $reportCard): array
    {
        $assignments = TeachingAssignment::query()
            ->with('subject')
            ->active()
            ->where('classroom_id', $reportCard->classroom_id)
            ->where('semester_id', $reportCard->semester_id)
            ->get();

        $scoresBySubject = SubjectScore::query()
            ->where('report_card_id', $reportCard->id)
            ->get()
            ->keyBy('subject_id');

        $missing = [];
        $submitted = 0;

        foreach ($assignments as $assignment) {
            $score = $scoresBySubject->get($assignment->subject_id);
            if (! $score) {
                $missing[] = $assignment->subject?->name ?? 'Mapel #'.$assignment->subject_id;
            } elseif ($score->is_submitted) {
                $submitted++;
            }
        }

        return [
            'assigned_count' => $assignments->count(),
            'recorded_count' => $scoresBySubject->count(),
            'submitted_count' => $submitted,
            'missing_subjects' => $missing,
        ];
    }

    private function generateDocumentNumber(ReportCard $card): string
    {
        $unitCode = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($card->educationUnit?->code ?? 'UNIT')) ?: 'UNIT');
        $yearCode = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($card->academicYear?->code ?? date('Y'))) ?: date('Y'));
        $termOrder = (int) ($card->semester?->term_order ?? 1);

        return sprintf('RPR/%s/%s/S%d/%05d', $unitCode, $yearCode, $termOrder, $card->id);
    }

    private function generateVerificationToken(): string
    {
        do {
            $candidate = Str::lower(bin2hex(random_bytes(24)));
        } while (ReportCard::query()->where('verification_token', $candidate)->exists());

        return $candidate;
    }
}

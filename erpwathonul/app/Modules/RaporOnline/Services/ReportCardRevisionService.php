<?php

namespace App\Modules\RaporOnline\Services;

use App\Modules\CoreSystem\Models\User;
use App\Modules\RaporOnline\Models\ReportCard;
use App\Modules\RaporOnline\Models\ReportCardRevision;
use App\Modules\RaporOnline\Models\SubjectComponentScore;
use App\Modules\RaporOnline\Models\SubjectScore;
use App\Modules\RaporOnline\Services\Concerns\ChecksConcurrency;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Executes strictly audited post-finalization score revisions without allowing silent overrides.
 */
class ReportCardRevisionService
{
    use ChecksConcurrency;

    public function __construct(
        private readonly GradeEntryService $gradeEntryService,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function revise(ReportCard $reportCard, array $data, User $actor): ReportCardRevision
    {
        return DB::transaction(function () use ($reportCard, $data, $actor): ReportCardRevision {
            /** @var ReportCard $lockedCard */
            $lockedCard = ReportCard::query()->with('student')->whereKey($reportCard->id)->lockForUpdate()->firstOrFail();

            $this->assertFreshTimestamp($lockedCard, $data['expected_updated_at'] ?? null, 'Rapor santri');

            if (! $lockedCard->isLocked()) {
                throw ValidationException::withMessages([
                    'status' => 'Alur revisi resmi hanya digunakan pada rapor berstatus Finalisasi atau Publikasi.',
                ]);
            }

            /** @var SubjectScore|null $subjectScore */
            $subjectScore = SubjectScore::query()
                ->with(['subject', 'gradingScheme.predicates', 'componentScores.assessmentComponent'])
                ->whereKey((int) $data['subject_score_id'])
                ->where('report_card_id', $lockedCard->id)
                ->lockForUpdate()
                ->first();

            if (! $subjectScore) {
                throw ValidationException::withMessages([
                    'subject_score_id' => 'Nilai mata pelajaran yang dipilih tidak terkait dengan rapor ini.',
                ]);
            }

            /** @var SubjectComponentScore|null $componentScore */
            $componentScore = SubjectComponentScore::query()
                ->with('assessmentComponent')
                ->where('subject_score_id', $subjectScore->id)
                ->where('assessment_component_id', (int) $data['assessment_component_id'])
                ->lockForUpdate()
                ->first();

            if (! $componentScore) {
                throw ValidationException::withMessages([
                    'assessment_component_id' => 'Komponen penilaian yang dipilih tidak ditemukan pada nilai mata pelajaran ini.',
                ]);
            }

            $oldComponentVal = round((float) $componentScore->score, 2);
            $newComponentVal = round((float) $data['new_score'], 2);

            if ($newComponentVal < 0.0 || $newComponentVal > 100.0) {
                throw ValidationException::withMessages([
                    'new_score' => 'Nilai revisi harus berada pada rentang 0 sampai 100.',
                ]);
            }

            $oldFinalScore = $subjectScore->final_score !== null ? number_format((float) $subjectScore->final_score, 2) : null;
            $componentScore->update(['score' => $newComponentVal]);

            // Recompute subject final score using preserved weight_percent_snapshot on each component row
            $allComponents = SubjectComponentScore::query()
                ->where('subject_score_id', $subjectScore->id)
                ->get();

            $weightedSum = 0.0;
            foreach ($allComponents as $item) {
                $weightedSum += ((float) $item->score * ((int) $item->weight_percent_snapshot / 100.0));
            }
            $recomputedFinal = round($weightedSum, 2);
            $predicate = $subjectScore->gradingScheme?->resolvePredicateForScore($recomputedFinal);

            $subjectScore->update([
                'final_score' => $recomputedFinal,
                'predicate_letter' => $predicate?->letter,
                'predicate_description' => $predicate?->description,
                'updated_by' => $actor->id,
            ]);

            $nextRevision = ((int) $lockedCard->revision_number) + 1;
            $newAverage = $this->gradeEntryService->recomputeReportCardAverage($lockedCard->id);

            $lockedCard->update([
                'final_average' => $newAverage,
                'revision_number' => $nextRevision,
                'last_revised_by' => $actor->id,
                'last_revised_at' => now(),
                'updated_by' => $actor->id,
            ]);

            $fieldLabel = ($subjectScore->subject?->name ?? 'Mapel').' — '.($componentScore->assessmentComponent?->name ?? 'Komponen');
            $reason = trim((string) $data['reason']);

            $revision = ReportCardRevision::query()->create([
                'report_card_id' => $lockedCard->id,
                'subject_score_id' => $subjectScore->id,
                'assessment_component_id' => $componentScore->assessment_component_id,
                'revision_number' => $nextRevision,
                'field_label' => $fieldLabel,
                'old_value' => number_format($oldComponentVal, 2)." (Akhir: {$oldFinalScore})",
                'new_value' => number_format($newComponentVal, 2).' (Akhir: '.number_format($recomputedFinal, 2).')',
                'reason' => $reason,
                'revised_by' => $actor->id,
                'revised_at' => now(),
            ]);

            $this->auditLogService->record(
                event: 'report_card.revised',
                module: 'report-cards',
                description: "Revisi #{$nextRevision} rapor {$lockedCard->student?->full_name} ({$fieldLabel}): ".number_format($oldComponentVal, 2).' -> '.number_format($newComponentVal, 2),
                actor: $actor,
                auditableType: ReportCard::class,
                auditableId: (string) $lockedCard->id,
                oldValues: [
                    'component_score' => $oldComponentVal,
                    'subject_final_score' => $oldFinalScore,
                    'revision_number' => $nextRevision - 1,
                ],
                newValues: [
                    'component_score' => $newComponentVal,
                    'subject_final_score' => $recomputedFinal,
                    'revision_number' => $nextRevision,
                    'reason' => $reason,
                ],
            );

            return $revision;
        });
    }
}

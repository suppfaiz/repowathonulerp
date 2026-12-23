<?php

namespace App\Modules\RaporOnline\Services;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\StudentEnrollment;
use App\Modules\ManajemenAkademik\Models\TeachingAssignment;
use App\Modules\RaporOnline\Models\GradingScheme;
use App\Modules\RaporOnline\Models\ReportCard;
use App\Modules\RaporOnline\Models\SubjectComponentScore;
use App\Modules\RaporOnline\Models\SubjectScore;
use App\Modules\RaporOnline\Services\Concerns\ChecksConcurrency;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Handles assignment-scoped teacher grade entry, automatic weighted score calculation, and audit trails.
 */
class GradeEntryService
{
    use ChecksConcurrency;

    public function __construct(
        private readonly GradingSchemeService $gradingSchemeService,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function resolveSchemeForAssignment(TeachingAssignment $assignment): GradingScheme
    {
        $assignment->loadMissing(['classroom.educationUnit', 'subject.curriculum']);

        return $this->gradingSchemeService->resolveActiveScheme(
            (int) $assignment->classroom->education_unit_id,
            $assignment->subject?->curriculum?->track,
        );
    }

    /**
     * @return Collection<int, TeachingAssignment>
     */
    public function assignmentsForUser(User $user, ?int $semesterId = null): Collection
    {
        $isAdmin = $user->hasAnyRole(['super-administrator', 'administrator-pondok', 'admin-akademik']);

        return TeachingAssignment::query()
            ->with(['classroom.educationUnit', 'subject.curriculum', 'semester.academicYear', 'teacher.staffMember'])
            ->active()
            ->when($semesterId !== null, fn ($q) => $q->where('semester_id', $semesterId))
            ->when(! $isAdmin, fn ($q) => $q->whereHas('teacher.staffMember', fn ($sq) => $sq->where('user_id', $user->id)))
            ->orderBy('classroom_id')
            ->orderBy('subject_id')
            ->get();
    }

    /**
     * @param  array<int|string, array<string, mixed>>  $rows
     * @return Collection<int, SubjectScore>
     */
    public function saveAssignmentScores(
        TeachingAssignment $assignment,
        array $rows,
        User $actor,
        bool $submit = false,
        ?string $expectedUpdatedAt = null,
    ): Collection {
        $assignment->loadMissing(['classroom', 'subject.curriculum', 'semester', 'teacher.staffMember']);

        if (! $assignment->is_active) {
            throw ValidationException::withMessages([
                'teaching_assignment_id' => 'Penugasan mengajar ini tidak lagi aktif.',
            ]);
        }

        $scheme = $this->resolveSchemeForAssignment($assignment);
        $components = $scheme->components;

        return DB::transaction(function () use ($assignment, $rows, $actor, $submit, $expectedUpdatedAt, $scheme, $components): Collection {
            $savedScores = collect();

            foreach ($rows as $row) {
                $enrollmentId = (int) ($row['student_enrollment_id'] ?? 0);

                /** @var StudentEnrollment $enrollment */
                $enrollment = StudentEnrollment::query()
                    ->with('student')
                    ->whereKey($enrollmentId)
                    ->where('classroom_id', $assignment->classroom_id)
                    ->where('academic_year_id', $assignment->academic_year_id)
                    ->first();

                if (! $enrollment) {
                    throw ValidationException::withMessages([
                        'rows' => 'Santri tidak terdaftar pada kelas dan tahun ajaran penugasan ini.',
                    ]);
                }

                $reportCard = ReportCard::query()->firstOrCreate(
                    [
                        'student_enrollment_id' => $enrollment->id,
                        'semester_id' => $assignment->semester_id,
                    ],
                    [
                        'student_id' => $enrollment->student_id,
                        'academic_year_id' => $assignment->academic_year_id,
                        'education_unit_id' => $assignment->classroom->education_unit_id,
                        'classroom_id' => $assignment->classroom_id,
                        'grading_scheme_id' => $scheme->id,
                        'status' => ReportCard::STATUS_DRAFT,
                        'created_by' => $actor->id,
                        'updated_by' => $actor->id,
                    ]
                );

                /** @var ReportCard $lockedCard */
                $lockedCard = ReportCard::query()->whereKey($reportCard->id)->lockForUpdate()->firstOrFail();

                if (! $lockedCard->isEditableByTeacher()) {
                    throw ValidationException::withMessages([
                        'rows' => "Rapor {$enrollment->student?->full_name} sudah berstatus {$lockedCard->statusLabel()} sehingga nilai tidak dapat diubah melalui form input reguler. Gunakan alur revisi resmi atau kembalikan ke draf terlebih dahulu.",
                    ]);
                }

                /** @var SubjectScore|null $existingScore */
                $existingScore = SubjectScore::query()
                    ->with('componentScores')
                    ->where('student_enrollment_id', $enrollment->id)
                    ->where('subject_id', $assignment->subject_id)
                    ->where('semester_id', $assignment->semester_id)
                    ->lockForUpdate()
                    ->first();

                if ($existingScore) {
                    $this->assertFreshTimestamp($existingScore, $expectedUpdatedAt, 'Nilai mata pelajaran');
                }

                $oldValues = $existingScore ? [
                    'final_score' => $existingScore->final_score,
                    'predicate_letter' => $existingScore->predicate_letter,
                    'components' => $existingScore->componentScores
                        ->pluck('score', 'assessment_component_id')
                        ->map(fn ($v): float => (float) $v)
                        ->all(),
                ] : null;

                $rawComponentScores = $row['scores'] ?? [];
                $scoresByComponentId = [];

                foreach ($components as $component) {
                    if (! array_key_exists($component->id, $rawComponentScores)) {
                        throw ValidationException::withMessages([
                            'rows' => "Nilai komponen {$component->name} wajib diisi untuk {$enrollment->student?->full_name}.",
                        ]);
                    }

                    $value = round((float) $rawComponentScores[$component->id], 2);
                    if ($value < 0.0 || $value > 100.0) {
                        throw ValidationException::withMessages([
                            'rows' => "Nilai {$component->name} harus berada pada rentang 0 sampai 100.",
                        ]);
                    }

                    $scoresByComponentId[$component->id] = $value;
                }

                $calculated = $this->gradingSchemeService->calculateSubjectResult($scheme, $scoresByComponentId);

                $subjectScore = $existingScore ?? new SubjectScore([
                    'report_card_id' => $lockedCard->id,
                    'student_enrollment_id' => $enrollment->id,
                    'student_id' => $enrollment->student_id,
                    'semester_id' => $assignment->semester_id,
                    'classroom_id' => $assignment->classroom_id,
                    'subject_id' => $assignment->subject_id,
                    'created_by' => $actor->id,
                ]);

                $subjectScore->fill([
                    'teaching_assignment_id' => $assignment->id,
                    'teacher_id' => $assignment->teacher_id,
                    'grading_scheme_id' => $scheme->id,
                    'final_score' => $calculated['final_score'],
                    'predicate_letter' => $calculated['predicate_letter'],
                    'predicate_description' => $calculated['predicate_description'],
                    'competency_notes' => isset($row['competency_notes']) ? trim((string) $row['competency_notes']) : null,
                    'is_submitted' => $submit ? true : (bool) $subjectScore->is_submitted,
                    'submitted_at' => $submit ? now() : $subjectScore->submitted_at,
                    'updated_by' => $actor->id,
                ]);
                $subjectScore->save();

                foreach ($components as $component) {
                    SubjectComponentScore::query()->updateOrCreate(
                        [
                            'subject_score_id' => $subjectScore->id,
                            'assessment_component_id' => $component->id,
                        ],
                        [
                            'score' => $scoresByComponentId[$component->id],
                            'weight_percent_snapshot' => (int) $component->weight_percent,
                        ]
                    );
                }

                if ($lockedCard->grading_scheme_id === null) {
                    $lockedCard->grading_scheme_id = $scheme->id;
                }
                $lockedCard->final_average = $this->recomputeReportCardAverage($lockedCard->id);
                $lockedCard->updated_by = $actor->id;
                $lockedCard->save();

                $this->auditLogService->record(
                    event: $submit ? 'subject_score.submitted' : 'subject_score.saved',
                    module: 'report-cards',
                    description: "Menyimpan nilai {$assignment->subject?->name} ({$assignment->classroom?->name}) untuk {$enrollment->student?->full_name}: {$calculated['final_score']} ({$calculated['predicate_letter']})",
                    actor: $actor,
                    auditableType: SubjectScore::class,
                    auditableId: (string) $subjectScore->id,
                    oldValues: $oldValues,
                    newValues: [
                        'final_score' => $calculated['final_score'],
                        'predicate_letter' => $calculated['predicate_letter'],
                        'components' => $scoresByComponentId,
                        'is_submitted' => $subjectScore->is_submitted,
                    ],
                );

                $savedScores->push($subjectScore->fresh('componentScores'));
            }

            return $savedScores;
        });
    }

    public function submitAssignmentScores(TeachingAssignment $assignment, User $actor): int
    {
        $assignment->loadMissing(['classroom', 'subject']);

        return DB::transaction(function () use ($assignment, $actor): int {
            $scores = SubjectScore::query()
                ->with('reportCard')
                ->where('teaching_assignment_id', $assignment->id)
                ->where('semester_id', $assignment->semester_id)
                ->lockForUpdate()
                ->get();

            if ($scores->isEmpty()) {
                throw ValidationException::withMessages([
                    'scores' => 'Simpan minimal satu nilai santri sebelum mengajukan ke Wali Kelas.',
                ]);
            }

            foreach ($scores as $score) {
                if ($score->reportCard && ! $score->reportCard->isEditableByTeacher()) {
                    throw ValidationException::withMessages([
                        'scores' => 'Sebagian rapor santri pada kelas ini sudah terkunci/terverifikasi dan tidak dapat diajukan ulang.',
                    ]);
                }

                $score->update([
                    'is_submitted' => true,
                    'submitted_at' => now(),
                    'updated_by' => $actor->id,
                ]);
            }

            $this->auditLogService->record(
                event: 'subject_score.batch_submitted',
                module: 'report-cards',
                description: "Mengajukan {$scores->count()} nilai mata pelajaran {$assignment->subject?->name} kelas {$assignment->classroom?->name} ke Wali Kelas",
                actor: $actor,
                auditableType: TeachingAssignment::class,
                auditableId: (string) $assignment->id,
                newValues: ['submitted_count' => $scores->count()],
            );

            return $scores->count();
        });
    }

    public function recomputeReportCardAverage(int $reportCardId): ?float
    {
        $average = SubjectScore::query()
            ->where('report_card_id', $reportCardId)
            ->whereNotNull('final_score')
            ->avg('final_score');

        return $average !== null ? round((float) $average, 2) : null;
    }
}

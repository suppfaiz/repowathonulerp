<?php

namespace App\Modules\RaporOnline\Services;

use App\Modules\CoreSystem\Models\User;
use App\Modules\RaporOnline\Models\AssessmentComponent;
use App\Modules\RaporOnline\Models\GradingPredicate;
use App\Modules\RaporOnline\Models\GradingScheme;
use App\Modules\RaporOnline\Models\ReportCard;
use App\Modules\RaporOnline\Services\Concerns\ChecksConcurrency;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Manages assessment weight schemas, predicate bands, deterministic score calculations, and historical locks.
 */
class GradingSchemeService
{
    use ChecksConcurrency;

    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): GradingScheme
    {
        $components = $this->normalizeComponents($data['components'] ?? []);
        $predicates = $this->normalizePredicates($data['predicates'] ?? []);
        $this->assertValidPredicates($predicates);

        return DB::transaction(function () use ($data, $components, $predicates, $actor): GradingScheme {
            $scheme = GradingScheme::query()->create([
                'education_unit_id' => (int) $data['education_unit_id'],
                'code' => strtoupper(trim((string) $data['code'])),
                'name' => trim((string) $data['name']),
                'track' => ! empty($data['track']) ? (string) $data['track'] : null,
                'passing_score' => round((float) $data['passing_score'], 2),
                'is_active' => false,
                'description' => $data['description'] ?? null,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $this->syncChildren($scheme, $components, $predicates);

            $this->auditLogService->record(
                event: 'grading_scheme.created',
                module: 'report-cards',
                description: "Membuat skema penilaian {$scheme->name} ({$scheme->code})",
                actor: $actor,
                auditableType: GradingScheme::class,
                auditableId: (string) $scheme->id,
                newValues: [
                    'code' => $scheme->code,
                    'education_unit_id' => $scheme->education_unit_id,
                    'track' => $scheme->track,
                    'passing_score' => $scheme->passing_score,
                    'total_weight' => collect($components)->sum('weight_percent'),
                ],
            );

            return $scheme->load(['components', 'predicates', 'educationUnit']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(GradingScheme $scheme, array $data, User $actor): GradingScheme
    {
        $components = $this->normalizeComponents($data['components'] ?? []);
        $predicates = $this->normalizePredicates($data['predicates'] ?? []);
        $this->assertValidPredicates($predicates);

        return DB::transaction(function () use ($scheme, $data, $components, $predicates, $actor): GradingScheme {
            /** @var GradingScheme $locked */
            $locked = GradingScheme::query()->with(['components', 'predicates'])->whereKey($scheme->id)->lockForUpdate()->firstOrFail();

            $this->assertFreshTimestamp($locked, $data['expected_updated_at'] ?? null, 'Skema penilaian');

            if ($locked->is_active) {
                $this->assertTotalWeightIs100($components);
            }

            if ($this->hasFinalizedReferences($locked) && $this->componentsChanged($locked, $components)) {
                throw ValidationException::withMessages([
                    'components' => 'Komponen dan bobot tidak dapat diubah secara destruktif karena skema sudah digunakan pada rapor berstatus Finalisasi/Publikasi. Buat skema baru untuk perubahan periode berikutnya.',
                ]);
            }

            $oldSnapshot = [
                'name' => $locked->name,
                'passing_score' => $locked->passing_score,
                'total_weight' => $locked->totalWeightPercent(),
            ];

            $locked->update([
                'education_unit_id' => (int) $data['education_unit_id'],
                'code' => strtoupper(trim((string) $data['code'])),
                'name' => trim((string) $data['name']),
                'track' => ! empty($data['track']) ? (string) $data['track'] : null,
                'passing_score' => round((float) $data['passing_score'], 2),
                'description' => $data['description'] ?? null,
                'updated_by' => $actor->id,
            ]);

            if (! $this->hasFinalizedReferences($locked)) {
                $locked->components()->delete();
                $locked->predicates()->delete();
                $this->syncChildren($locked, $components, $predicates);
            }

            $this->auditLogService->record(
                event: 'grading_scheme.updated',
                module: 'report-cards',
                description: "Memperbarui skema penilaian {$locked->name} ({$locked->code})",
                actor: $actor,
                auditableType: GradingScheme::class,
                auditableId: (string) $locked->id,
                oldValues: $oldSnapshot,
                newValues: [
                    'name' => $locked->name,
                    'passing_score' => $locked->passing_score,
                    'total_weight' => collect($components)->sum('weight_percent'),
                ],
            );

            return $locked->fresh(['components', 'predicates', 'educationUnit']);
        });
    }

    public function activate(GradingScheme $scheme, User $actor): GradingScheme
    {
        return DB::transaction(function () use ($scheme, $actor): GradingScheme {
            /** @var GradingScheme $locked */
            $locked = GradingScheme::query()->with(['components', 'predicates'])->whereKey($scheme->id)->lockForUpdate()->firstOrFail();

            $components = $locked->components->map(fn (AssessmentComponent $c): array => [
                'code' => $c->code,
                'name' => $c->name,
                'weight_percent' => (int) $c->weight_percent,
                'sort_order' => (int) $c->sort_order,
            ])->all();

            $predicates = $locked->predicates->map(fn (GradingPredicate $p): array => [
                'letter' => $p->letter,
                'min_score' => (float) $p->min_score,
                'max_score' => (float) $p->max_score,
                'description' => $p->description,
            ])->all();

            $this->assertTotalWeightIs100($components);
            $this->assertValidPredicates($predicates);

            // Enforce single active scheme per (education_unit_id, track) scope
            GradingScheme::query()
                ->where('education_unit_id', $locked->education_unit_id)
                ->when(
                    $locked->track === null,
                    fn ($q) => $q->whereNull('track'),
                    fn ($q) => $q->where('track', $locked->track),
                )
                ->where('id', '!=', $locked->id)
                ->where('is_active', true)
                ->update(['is_active' => false, 'updated_by' => $actor->id]);

            $locked->update([
                'is_active' => true,
                'updated_by' => $actor->id,
            ]);

            $this->auditLogService->record(
                event: 'grading_scheme.activated',
                module: 'report-cards',
                description: "Mengaktifkan skema penilaian {$locked->name} ({$locked->code}) dengan total bobot 100%",
                actor: $actor,
                auditableType: GradingScheme::class,
                auditableId: (string) $locked->id,
                newValues: ['is_active' => true, 'education_unit_id' => $locked->education_unit_id, 'track' => $locked->track],
            );

            return $locked->fresh(['components', 'predicates', 'educationUnit']);
        });
    }

    public function resolveActiveScheme(int $educationUnitId, ?string $track = null): GradingScheme
    {
        if ($track !== null) {
            $tracked = GradingScheme::query()
                ->with(['components', 'predicates'])
                ->where('education_unit_id', $educationUnitId)
                ->where('track', $track)
                ->where('is_active', true)
                ->first();

            if ($tracked) {
                return $tracked;
            }
        }

        $unitDefault = GradingScheme::query()
            ->with(['components', 'predicates'])
            ->where('education_unit_id', $educationUnitId)
            ->whereNull('track')
            ->where('is_active', true)
            ->first()
            ?? GradingScheme::query()
                ->with(['components', 'predicates'])
                ->where('education_unit_id', $educationUnitId)
                ->where('is_active', true)
                ->first();

        if (! $unitDefault) {
            throw ValidationException::withMessages([
                'grading_scheme_id' => 'Belum ada skema penilaian aktif untuk Unit Pendidikan ini. Hubungi Admin Akademik untuk mengaktifkan skema bobot 100%.',
            ]);
        }

        if ($unitDefault->totalWeightPercent() !== 100) {
            throw ValidationException::withMessages([
                'grading_scheme_id' => 'Skema penilaian aktif pada unit ini tidak memiliki total bobot tepat 100%.',
            ]);
        }

        return $unitDefault;
    }

    /**
     * @param  array<int, float>  $scoresByComponentId
     * @return array{final_score: float, predicate_letter: ?string, predicate_description: ?string}
     */
    public function calculateSubjectResult(GradingScheme $scheme, array $scoresByComponentId): array
    {
        $scheme->loadMissing(['components', 'predicates']);

        $weightedSum = 0.0;
        foreach ($scheme->components as $component) {
            $rawScore = (float) ($scoresByComponentId[$component->id] ?? 0.0);
            $weightedSum += ($rawScore * ((int) $component->weight_percent / 100.0));
        }

        $finalScore = round($weightedSum, 2);
        $predicate = $scheme->resolvePredicateForScore($finalScore);

        return [
            'final_score' => $finalScore,
            'predicate_letter' => $predicate?->letter,
            'predicate_description' => $predicate?->description,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $raw
     * @return list<array{code: string, name: string, weight_percent: int, sort_order: int}>
     */
    private function normalizeComponents(array $raw): array
    {
        $seenCodes = [];
        $normalized = [];

        foreach (array_values($raw) as $index => $item) {
            $code = strtoupper(trim((string) ($item['code'] ?? '')));
            if ($code === '') {
                throw ValidationException::withMessages(['components' => 'Kode setiap komponen penilaian wajib diisi.']);
            }
            if (in_array($code, $seenCodes, true)) {
                throw ValidationException::withMessages(['components' => "Kode komponen {$code} duplikat di dalam satu skema."]);
            }
            $seenCodes[] = $code;

            $normalized[] = [
                'code' => $code,
                'name' => trim((string) ($item['name'] ?? '')),
                'weight_percent' => (int) ($item['weight_percent'] ?? 0),
                'sort_order' => (int) ($item['sort_order'] ?? ($index + 1)),
            ];
        }

        return $normalized;
    }

    /**
     * @param  array<int, array<string, mixed>>  $raw
     * @return list<array{letter: string, min_score: float, max_score: float, description: string}>
     */
    private function normalizePredicates(array $raw): array
    {
        $seenLetters = [];
        $normalized = [];

        foreach ($raw as $item) {
            $letter = strtoupper(trim((string) ($item['letter'] ?? '')));
            if ($letter === '') {
                throw ValidationException::withMessages(['predicates' => 'Huruf predikat wajib diisi.']);
            }
            if (in_array($letter, $seenLetters, true)) {
                throw ValidationException::withMessages(['predicates' => "Huruf predikat {$letter} duplikat di dalam satu skema."]);
            }
            $seenLetters[] = $letter;

            $normalized[] = [
                'letter' => $letter,
                'min_score' => round((float) ($item['min_score'] ?? 0), 2),
                'max_score' => round((float) ($item['max_score'] ?? 0), 2),
                'description' => trim((string) ($item['description'] ?? '')),
            ];
        }

        return $normalized;
    }

    /**
     * @param  list<array{code: string, name: string, weight_percent: int, sort_order: int}>  $components
     */
    private function assertTotalWeightIs100(array $components): void
    {
        $sum = array_sum(array_column($components, 'weight_percent'));
        if ($sum !== 100) {
            $diff = 100 - $sum;
            $label = $diff > 0 ? "kurang {$diff}%" : 'kelebihan '.abs($diff).'%';

            throw ValidationException::withMessages([
                'components' => "Total bobot komponen harus tepat 100%. Total saat ini {$sum}% ({$label}).",
            ]);
        }
    }

    /**
     * @param  list<array{letter: string, min_score: float, max_score: float, description: string}>  $predicates
     */
    private function assertValidPredicates(array $predicates): void
    {
        if ($predicates === []) {
            throw ValidationException::withMessages(['predicates' => 'Minimal satu skala predikat harus didefinisikan.']);
        }

        $sorted = $predicates;
        usort($sorted, fn (array $a, array $b): int => $a['min_score'] <=> $b['min_score']);

        if (abs($sorted[0]['min_score'] - 0.0) > 0.001) {
            throw ValidationException::withMessages(['predicates' => 'Skala predikat terendah harus dimulai dari nilai 0.00.']);
        }

        $last = $sorted[count($sorted) - 1];
        if (abs($last['max_score'] - 100.0) > 0.001) {
            throw ValidationException::withMessages(['predicates' => 'Skala predikat tertinggi harus berakhir pada nilai 100.00.']);
        }

        foreach ($sorted as $index => $band) {
            if ($band['min_score'] > $band['max_score']) {
                throw ValidationException::withMessages(['predicates' => "Nilai minimum predikat {$band['letter']} melebihi nilai maksimumnya."]);
            }

            if ($index > 0) {
                $prev = $sorted[$index - 1];
                $gap = round($band['min_score'] - $prev['max_score'], 2);

                if ($gap <= 0.0) {
                    throw ValidationException::withMessages([
                        'predicates' => "Rentang predikat {$prev['letter']} dan {$band['letter']} saling tumpang tindih.",
                    ]);
                }

                if ($gap > 0.01) {
                    throw ValidationException::withMessages([
                        'predicates' => "Terdapat celah nilai antara predikat {$prev['letter']} ({$prev['max_score']}) dan {$band['letter']} ({$band['min_score']}).",
                    ]);
                }
            }
        }
    }

    private function hasFinalizedReferences(GradingScheme $scheme): bool
    {
        return $scheme->subjectScores()
            ->whereHas('reportCard', fn ($q) => $q->whereIn('status', [
                ReportCard::STATUS_FINALIZED,
                ReportCard::STATUS_PUBLISHED,
            ]))
            ->exists();
    }

    /**
     * @param  list<array{code: string, name: string, weight_percent: int, sort_order: int}>  $newComponents
     */
    private function componentsChanged(GradingScheme $scheme, array $newComponents): bool
    {
        $existing = $scheme->components
            ->sortBy('sort_order')
            ->values()
            ->map(fn (AssessmentComponent $c): array => [
                'code' => $c->code,
                'weight_percent' => (int) $c->weight_percent,
            ])->all();

        $incoming = collect($newComponents)
            ->sortBy('sort_order')
            ->values()
            ->map(fn (array $c): array => [
                'code' => $c['code'],
                'weight_percent' => (int) $c['weight_percent'],
            ])->all();

        return $existing !== $incoming;
    }

    /**
     * @param  list<array{code: string, name: string, weight_percent: int, sort_order: int}>  $components
     * @param  list<array{letter: string, min_score: float, max_score: float, description: string}>  $predicates
     */
    private function syncChildren(GradingScheme $scheme, array $components, array $predicates): void
    {
        foreach ($components as $component) {
            $scheme->components()->create($component);
        }

        // Order descending by max_score for display (A, B, C, D)
        $orderedPredicates = $predicates;
        usort($orderedPredicates, fn (array $a, array $b): int => $b['max_score'] <=> $a['max_score']);

        foreach (array_values($orderedPredicates) as $idx => $predicate) {
            $scheme->predicates()->create([
                ...$predicate,
                'sort_order' => $idx + 1,
            ]);
        }
    }
}

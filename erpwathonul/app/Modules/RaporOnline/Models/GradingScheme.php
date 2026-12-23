<?php

namespace App\Modules\RaporOnline\Models;

use App\Modules\CoreSystem\Models\User;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\RaporOnline\Models\Concerns\HasPublicId;
use Database\Factories\GradingSchemeFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Configurable assessment weight and predicate scale bound to an education unit and optional curriculum track.
 */
class GradingScheme extends Model
{
    /** @use HasFactory<GradingSchemeFactory> */
    use HasFactory;
    use HasPublicId;
    use SoftDeletes;

    protected $table = 'grading_schemes';

    public const TRACKS = [
        'formal' => 'Formal',
        'diniyah' => 'Diniyah',
        'tahfidz' => 'Tahfidz',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'public_id',
        'education_unit_id',
        'code',
        'name',
        'track',
        'passing_score',
        'is_active',
        'description',
        'created_by',
        'updated_by',
    ];

    protected static function newFactory(): GradingSchemeFactory
    {
        return GradingSchemeFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'passing_score' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function educationUnit(): BelongsTo
    {
        return $this->belongsTo(EducationUnit::class, 'education_unit_id');
    }

    public function components(): HasMany
    {
        return $this->hasMany(AssessmentComponent::class, 'grading_scheme_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function predicates(): HasMany
    {
        return $this->hasMany(GradingPredicate::class, 'grading_scheme_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function subjectScores(): HasMany
    {
        return $this->hasMany(SubjectScore::class, 'grading_scheme_id');
    }

    public function reportCards(): HasMany
    {
        return $this->hasMany(ReportCard::class, 'grading_scheme_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function totalWeightPercent(): int
    {
        if ($this->relationLoaded('components')) {
            return (int) $this->components->sum('weight_percent');
        }

        return (int) $this->components()->sum('weight_percent');
    }

    public function resolvePredicateForScore(float $score): ?GradingPredicate
    {
        $predicates = $this->relationLoaded('predicates')
            ? $this->predicates
            : $this->predicates()->get();

        $rounded = round($score, 2);

        return $predicates->first(function (GradingPredicate $predicate) use ($rounded): bool {
            return $rounded >= (float) $predicate->min_score
                && $rounded <= (float) $predicate->max_score;
        });
    }
}

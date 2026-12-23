<?php

namespace App\Modules\RaporOnline\Models;

use App\Modules\RaporOnline\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Single weighted assessment component (e.g., Tugas, Praktik, PTS, PAS) inside a grading scheme.
 */
class AssessmentComponent extends Model
{
    use HasPublicId;

    protected $table = 'assessment_components';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'public_id',
        'grading_scheme_id',
        'code',
        'name',
        'weight_percent',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'weight_percent' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function gradingScheme(): BelongsTo
    {
        return $this->belongsTo(GradingScheme::class, 'grading_scheme_id');
    }

    public function componentScores(): HasMany
    {
        return $this->hasMany(SubjectComponentScore::class, 'assessment_component_id');
    }
}

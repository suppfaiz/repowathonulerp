<?php

namespace App\Modules\RaporOnline\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Individual component score with weight snapshot persisted at grade save/revision time.
 */
class SubjectComponentScore extends Model
{
    protected $table = 'subject_component_scores';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'subject_score_id',
        'assessment_component_id',
        'score',
        'weight_percent_snapshot',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
            'weight_percent_snapshot' => 'integer',
        ];
    }

    public function subjectScore(): BelongsTo
    {
        return $this->belongsTo(SubjectScore::class, 'subject_score_id');
    }

    public function assessmentComponent(): BelongsTo
    {
        return $this->belongsTo(AssessmentComponent::class, 'assessment_component_id');
    }
}

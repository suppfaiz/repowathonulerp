<?php

namespace App\Modules\RaporOnline\Models;

use App\Modules\CoreSystem\Models\User;
use App\Modules\RaporOnline\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Immutable historical revision record created for post-finalization report card corrections.
 */
class ReportCardRevision extends Model
{
    use HasPublicId;

    protected $table = 'report_card_revisions';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'public_id',
        'report_card_id',
        'subject_score_id',
        'assessment_component_id',
        'revision_number',
        'field_label',
        'old_value',
        'new_value',
        'reason',
        'revised_by',
        'revised_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'revision_number' => 'integer',
            'revised_at' => 'datetime',
        ];
    }

    public function reportCard(): BelongsTo
    {
        return $this->belongsTo(ReportCard::class, 'report_card_id');
    }

    public function subjectScore(): BelongsTo
    {
        return $this->belongsTo(SubjectScore::class, 'subject_score_id');
    }

    public function assessmentComponent(): BelongsTo
    {
        return $this->belongsTo(AssessmentComponent::class, 'assessment_component_id');
    }

    public function reviser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revised_by');
    }
}

<?php

namespace App\Modules\RaporOnline\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Score band mapping a numeric [min_score, max_score] range to a letter predicate and description.
 */
class GradingPredicate extends Model
{
    protected $table = 'grading_predicates';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'grading_scheme_id',
        'letter',
        'min_score',
        'max_score',
        'description',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'min_score' => 'decimal:2',
            'max_score' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    public function gradingScheme(): BelongsTo
    {
        return $this->belongsTo(GradingScheme::class, 'grading_scheme_id');
    }
}

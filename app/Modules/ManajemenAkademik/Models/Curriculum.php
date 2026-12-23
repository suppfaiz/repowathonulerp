<?php

namespace App\Modules\ManajemenAkademik\Models;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\Concerns\HasPublicId;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Curriculum master bound to an education unit (formal, diniyah, or tahfidz).
 */
class Curriculum extends Model
{
    use HasPublicId;
    use SoftDeletes;

    protected $table = 'curricula';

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
        'effective_year',
        'is_active',
        'description',
        'created_by',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'effective_year' => 'integer',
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

    public function subjects(): HasMany
    {
        return $this->hasMany(Subject::class, 'curriculum_id')->orderBy('code');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}

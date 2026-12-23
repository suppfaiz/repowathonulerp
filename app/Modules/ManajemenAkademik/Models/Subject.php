<?php

namespace App\Modules\ManajemenAkademik\Models;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\Concerns\HasPublicId;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use Database\Factories\SubjectFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Subject catalog item belonging to a curriculum and education unit.
 */
class Subject extends Model
{
    /** @use HasFactory<SubjectFactory> */
    use HasFactory;
    use HasPublicId;
    use SoftDeletes;

    protected $table = 'subjects';

    public const CATEGORIES = [
        'umum' => 'Umum',
        'diniyah' => 'Diniyah',
        'tahfidz' => 'Tahfidz',
        'muatan_lokal' => 'Muatan Lokal',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'public_id',
        'curriculum_id',
        'education_unit_id',
        'code',
        'name',
        'category',
        'grade_level',
        'weekly_hours',
        'is_active',
        'description',
        'created_by',
        'updated_by',
    ];

    protected static function newFactory(): SubjectFactory
    {
        return SubjectFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'weekly_hours' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function curriculum(): BelongsTo
    {
        return $this->belongsTo(Curriculum::class, 'curriculum_id');
    }

    public function educationUnit(): BelongsTo
    {
        return $this->belongsTo(EducationUnit::class, 'education_unit_id');
    }

    public function teachingAssignments(): HasMany
    {
        return $this->hasMany(TeachingAssignment::class, 'subject_id');
    }

    public function scheduleSlots(): HasMany
    {
        return $this->hasMany(ScheduleSlot::class, 'subject_id');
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

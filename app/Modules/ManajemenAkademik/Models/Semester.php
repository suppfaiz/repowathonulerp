<?php

namespace App\Modules\ManajemenAkademik\Models;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Represents a semester term within an AcademicYear, where at most one semester is active globally.
 */
class Semester extends Model
{
    use HasPublicId;
    use SoftDeletes;

    protected $table = 'semesters';

    public const STATUSES = [
        'draft' => 'Rancangan',
        'aktif' => 'Aktif',
        'selesai' => 'Selesai',
    ];

    public const TERM_LABELS = [
        1 => 'Ganjil',
        2 => 'Genap',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'public_id',
        'academic_year_id',
        'code',
        'name',
        'term_order',
        'start_date',
        'end_date',
        'is_active',
        'status',
        'created_by',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'term_order' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function teachingAssignments(): HasMany
    {
        return $this->hasMany(TeachingAssignment::class, 'semester_id');
    }

    public function scheduleSlots(): HasMany
    {
        return $this->hasMany(ScheduleSlot::class, 'semester_id');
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

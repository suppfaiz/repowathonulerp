<?php

namespace App\Modules\PpdbOnline\Models;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\AcademicYear;
use App\Modules\PpdbOnline\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Seasonal admission wave governing open dates, target academic year, and optional capacity quota.
 */
class PpdbWave extends Model
{
    use HasPublicId;
    use SoftDeletes;

    protected $table = 'ppdb_waves';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'public_id',
        'academic_year_id',
        'code',
        'name',
        'start_date',
        'end_date',
        'quota',
        'registration_fee',
        'requirements_summary',
        'description',
        'is_active',
        'created_by',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'quota' => 'integer',
            'registration_fee' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function scopeCurrentlyOpen(Builder $query): Builder
    {
        $today = now()->toDateString();

        return $query
            ->where('is_active', true)
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today);
    }

    public function isCurrentlyOpen(): bool
    {
        if (! $this->is_active || ! $this->start_date || ! $this->end_date) {
            return false;
        }

        $today = now()->toDateString();

        return $this->start_date->toDateString() <= $today
            && $this->end_date->toDateString() >= $today;
    }

    public function remainingQuota(): ?int
    {
        if ($this->quota === null) {
            return null;
        }

        $occupied = $this->applicants()
            ->where('status', '!=', PpdbApplicant::STATUS_REJECTED)
            ->count();

        return max(0, $this->quota - $occupied);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function applicants(): HasMany
    {
        return $this->hasMany(PpdbApplicant::class, 'ppdb_wave_id');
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

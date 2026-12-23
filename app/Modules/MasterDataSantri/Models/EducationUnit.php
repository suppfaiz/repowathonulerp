<?php

namespace App\Modules\MasterDataSantri\Models;

use Database\Factories\EducationUnitFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Formal, diniyah, or tahfidz educational unit within the pesantren.
 */
class EducationUnit extends Model
{
    /** @use HasFactory<EducationUnitFactory> */
    use HasFactory;

    protected $table = 'education_units';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'public_id',
        'code',
        'name',
        'category',
        'level_order',
        'description',
        'is_active',
    ];

    protected static function booted(): void
    {
        static::creating(function (EducationUnit $unit): void {
            if (empty($unit->public_id)) {
                $unit->public_id = (string) Str::ulid();
            }
            $unit->code = trim($unit->code);
        });

        static::updating(function (EducationUnit $unit): void {
            if ($unit->isDirty('public_id')) {
                $unit->public_id = (string) $unit->getOriginal('public_id');
            }
        });
    }

    protected static function newFactory(): EducationUnitFactory
    {
        return EducationUnitFactory::new();
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('level_order')->orderBy('name');
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class, 'education_unit_id');
    }
}

<?php

namespace App\Modules\ManajemenAsrama\Models;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\Concerns\HasPublicId;
use App\Modules\MasterDataPegawai\Models\StaffMember;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Gender-separated pesantren dormitory building.
 */
class DormitoryBuilding extends Model
{
    use HasPublicId;
    use SoftDeletes;

    protected $table = 'dormitory_buildings';

    public const GENDER_POLICIES = ['putra', 'putri'];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'public_id',
        'code',
        'name',
        'gender_policy',
        'supervisor_staff_id',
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
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'supervisor_staff_id');
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(DormitoryRoom::class, 'dormitory_building_id')->orderBy('code');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

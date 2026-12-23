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
 * Capacity-guarded dormitory room supervised by a Musyrif/Musyrifah.
 */
class DormitoryRoom extends Model
{
    use HasPublicId;
    use SoftDeletes;

    protected $table = 'dormitory_rooms';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'public_id',
        'dormitory_building_id',
        'code',
        'name',
        'floor',
        'capacity',
        'musyrif_staff_id',
        'is_active',
        'notes',
        'created_by',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function building(): BelongsTo
    {
        return $this->belongsTo(DormitoryBuilding::class, 'dormitory_building_id');
    }

    public function musyrif(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'musyrif_staff_id');
    }

    public function placements(): HasMany
    {
        return $this->hasMany(DormitoryPlacement::class, 'dormitory_room_id');
    }

    public function activePlacements(): HasMany
    {
        return $this->hasMany(DormitoryPlacement::class, 'dormitory_room_id')
            ->where('status', DormitoryPlacement::STATUS_ACTIVE);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

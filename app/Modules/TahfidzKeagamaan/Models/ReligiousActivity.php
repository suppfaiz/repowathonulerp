<?php

namespace App\Modules\TahfidzKeagamaan\Models;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\Concerns\HasPublicId;
use App\Modules\ManajemenAsrama\Models\DormitoryBuilding;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Scheduled pesantren religious activity execution and participation record.
 */
class ReligiousActivity extends Model
{
    use HasPublicId;

    protected $table = 'religious_activities';

    public const ACTIVITY_TYPES = ['kajian_kitab', 'shalat_jamaah', 'muhadhoroh', 'khataman', 'bakti_sosial', 'lainnya'];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'public_id',
        'title',
        'activity_type',
        'activity_date',
        'location',
        'education_unit_id',
        'dormitory_building_id',
        'participant_count',
        'summary',
        'recorded_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activity_date' => 'date',
            'participant_count' => 'integer',
        ];
    }

    public function educationUnit(): BelongsTo
    {
        return $this->belongsTo(EducationUnit::class, 'education_unit_id');
    }

    public function dormitoryBuilding(): BelongsTo
    {
        return $this->belongsTo(DormitoryBuilding::class, 'dormitory_building_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}

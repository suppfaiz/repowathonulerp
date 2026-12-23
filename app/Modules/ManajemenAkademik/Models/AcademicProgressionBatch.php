<?php

namespace App\Modules\ManajemenAkademik\Models;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\Concerns\HasPublicId;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Audit batch header recording mass promotion, retention, or graduation transitions.
 */
class AcademicProgressionBatch extends Model
{
    use HasPublicId;

    protected $table = 'academic_progression_batches';

    public const ACTION_PROMOTE = 'promote';

    public const ACTION_GRADUATE = 'graduate';

    public const ACTION_LABELS = [
        self::ACTION_PROMOTE => 'Kenaikan / Tinggal Kelas',
        self::ACTION_GRADUATE => 'Kelulusan',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'public_id',
        'source_academic_year_id',
        'target_academic_year_id',
        'education_unit_id',
        'source_classroom_id',
        'target_classroom_id',
        'action_type',
        'total_processed',
        'promoted_count',
        'retained_count',
        'graduated_count',
        'executed_by',
        'executed_at',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_processed' => 'integer',
            'promoted_count' => 'integer',
            'retained_count' => 'integer',
            'graduated_count' => 'integer',
            'executed_at' => 'datetime',
        ];
    }

    public function sourceAcademicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'source_academic_year_id');
    }

    public function targetAcademicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'target_academic_year_id');
    }

    public function educationUnit(): BelongsTo
    {
        return $this->belongsTo(EducationUnit::class, 'education_unit_id');
    }

    public function sourceClassroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'source_classroom_id');
    }

    public function targetClassroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'target_classroom_id');
    }

    public function executor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'executed_by');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(StudentEnrollment::class, 'progression_batch_id');
    }
}

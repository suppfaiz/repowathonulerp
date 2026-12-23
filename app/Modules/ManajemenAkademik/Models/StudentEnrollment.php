<?php

namespace App\Modules\ManajemenAkademik\Models;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\Concerns\HasPublicId;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\MasterDataSantri\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Auditable student classroom placement record scoped by academic year and education unit track.
 */
class StudentEnrollment extends Model
{
    use HasPublicId;

    protected $table = 'student_enrollments';

    public const STATUS_ACTIVE = 'aktif';

    public const STATUS_TRANSFERRED = 'pindah_kelas';

    public const STATUS_PROMOTED = 'naik_kelas';

    public const STATUS_RETAINED = 'tinggal_kelas';

    public const STATUS_GRADUATED = 'lulus';

    public const STATUS_WITHDRAWN = 'keluar';

    public const STATUS_LABELS = [
        self::STATUS_ACTIVE => 'Aktif',
        self::STATUS_TRANSFERRED => 'Pindah Kelas',
        self::STATUS_PROMOTED => 'Naik Kelas',
        self::STATUS_RETAINED => 'Tinggal Kelas',
        self::STATUS_GRADUATED => 'Lulus',
        self::STATUS_WITHDRAWN => 'Keluar',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'public_id',
        'student_id',
        'academic_year_id',
        'education_unit_id',
        'classroom_id',
        'progression_batch_id',
        'status',
        'active_track_key',
        'started_at',
        'ended_at',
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
            'started_at' => 'date',
            'ended_at' => 'date',
        ];
    }

    public static function makeActiveTrackKey(int $studentId, int $academicYearId, int $educationUnitId): string
    {
        return sprintf('%d:%d:%d', $studentId, $academicYearId, $educationUnitId);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function educationUnit(): BelongsTo
    {
        return $this->belongsTo(EducationUnit::class, 'education_unit_id');
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'classroom_id');
    }

    public function progressionBatch(): BelongsTo
    {
        return $this->belongsTo(AcademicProgressionBatch::class, 'progression_batch_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function reportCards(): HasMany
    {
        $reportCardClass = \App\Modules\RaporOnline\Models\ReportCard::class;

        if (! class_exists($reportCardClass)) {
            throw new \RuntimeException('ReportCard model is not available yet.');
        }

        return $this->hasMany($reportCardClass, 'student_enrollment_id');
    }
}

<?php

namespace App\Modules\ManajemenAkademik\Models;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\Concerns\HasPublicId;
use App\Modules\MasterDataPegawai\Models\Teacher;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use Database\Factories\ClassroomFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Classroom/rombel tied to an academic year, education unit, and optional homeroom teacher.
 */
class Classroom extends Model
{
    /** @use HasFactory<ClassroomFactory> */
    use HasFactory;
    use HasPublicId;
    use SoftDeletes;

    protected $table = 'classrooms';

    public const GENDER_POLICIES = [
        'putra' => 'Putra (L)',
        'putri' => 'Putri (P)',
        'campur' => 'Campur',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'public_id',
        'academic_year_id',
        'education_unit_id',
        'homeroom_teacher_id',
        'code',
        'name',
        'grade_level',
        'grade_order',
        'room_name',
        'gender_policy',
        'capacity',
        'is_active',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected static function newFactory(): ClassroomFactory
    {
        return ClassroomFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'grade_order' => 'integer',
            'capacity' => 'integer',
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

    public function educationUnit(): BelongsTo
    {
        return $this->belongsTo(EducationUnit::class, 'education_unit_id');
    }

    public function homeroomTeacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'homeroom_teacher_id');
    }

    public function teachingAssignments(): HasMany
    {
        return $this->hasMany(TeachingAssignment::class, 'classroom_id');
    }

    public function scheduleSlots(): HasMany
    {
        return $this->hasMany(ScheduleSlot::class, 'classroom_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(StudentEnrollment::class, 'classroom_id');
    }

    public function activeEnrollments(): HasMany
    {
        return $this->hasMany(StudentEnrollment::class, 'classroom_id')
            ->where('status', StudentEnrollment::STATUS_ACTIVE);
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

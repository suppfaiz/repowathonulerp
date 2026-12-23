<?php

namespace App\Modules\RaporOnline\Models;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\AcademicYear;
use App\Modules\ManajemenAkademik\Models\Classroom;
use App\Modules\ManajemenAkademik\Models\Semester;
use App\Modules\ManajemenAkademik\Models\StudentEnrollment;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\RaporOnline\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Official semester report card summary and workflow container bound to a student enrollment.
 */
class ReportCard extends Model
{
    use HasPublicId;

    protected $table = 'report_cards';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_VERIFIED = 'verified';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_FINALIZED = 'finalized';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_LABELS = [
        self::STATUS_DRAFT => 'Draft Nilai',
        self::STATUS_VERIFIED => 'Verifikasi Wali Kelas',
        self::STATUS_APPROVED => 'Persetujuan Pimpinan',
        self::STATUS_FINALIZED => 'Finalisasi (Terkunci)',
        self::STATUS_PUBLISHED => 'Publikasi',
    ];

    public const CONDUCT_GRADES = [
        'Sangat Baik' => 'Sangat Baik (Mumtaz)',
        'Baik' => 'Baik (Jayyid)',
        'Cukup' => 'Cukup (Maqbul)',
        'Perlu Pembinaan' => 'Perlu Pembinaan',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'public_id',
        'student_id',
        'student_enrollment_id',
        'academic_year_id',
        'semester_id',
        'education_unit_id',
        'classroom_id',
        'grading_scheme_id',
        'status',
        'document_number',
        'verification_token',
        'sick_days',
        'excused_days',
        'unexcused_days',
        'conduct_grade',
        'conduct_notes',
        'homeroom_notes',
        'final_average',
        'revision_number',
        'verified_by',
        'verified_at',
        'approved_by',
        'approved_at',
        'finalized_by',
        'finalized_at',
        'published_by',
        'published_at',
        'last_revised_by',
        'last_revised_at',
        'created_by',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sick_days' => 'integer',
            'excused_days' => 'integer',
            'unexcused_days' => 'integer',
            'final_average' => 'decimal:2',
            'revision_number' => 'integer',
            'verified_at' => 'datetime',
            'approved_at' => 'datetime',
            'finalized_at' => 'datetime',
            'published_at' => 'datetime',
            'last_revised_at' => 'datetime',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    public function scopeFinalizedOrPublished(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_FINALIZED, self::STATUS_PUBLISHED]);
    }

    public function isLocked(): bool
    {
        return in_array($this->status, [self::STATUS_FINALIZED, self::STATUS_PUBLISHED], true);
    }

    public function isEditableByTeacher(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isFinalizedOrPublished(): bool
    {
        return $this->isLocked();
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function studentEnrollment(): BelongsTo
    {
        return $this->belongsTo(StudentEnrollment::class, 'student_enrollment_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class, 'semester_id');
    }

    public function educationUnit(): BelongsTo
    {
        return $this->belongsTo(EducationUnit::class, 'education_unit_id');
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'classroom_id');
    }

    public function gradingScheme(): BelongsTo
    {
        return $this->belongsTo(GradingScheme::class, 'grading_scheme_id');
    }

    public function subjectScores(): HasMany
    {
        return $this->hasMany(SubjectScore::class, 'report_card_id')->orderBy('id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(ReportCardRevision::class, 'report_card_id')->orderByDesc('revision_number')->orderByDesc('id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function finalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    public function lastReviser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_revised_by');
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

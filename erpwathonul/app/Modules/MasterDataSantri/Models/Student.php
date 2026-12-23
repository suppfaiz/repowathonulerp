<?php

namespace App\Modules\MasterDataSantri\Models;

use App\Modules\CoreSystem\Models\User;
use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Core pesantren student record identified permanently by ULID public_id.
 */
class Student extends Model
{
    /** @use HasFactory<StudentFactory> */
    use HasFactory;
    use SoftDeletes;

    protected $table = 'students';

    public const STATUSES = ['aktif', 'cuti', 'lulus', 'pindah', 'keluar'];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'public_id',
        'user_id',
        'education_unit_id',
        'nis',
        'nisn',
        'nik',
        'full_name',
        'nickname',
        'gender',
        'birth_place',
        'birth_date',
        'child_order',
        'siblings_count',
        'blood_type',
        'health_notes',
        'phone',
        'email',
        'address_line',
        'rt_rw',
        'village',
        'district',
        'city',
        'province',
        'postal_code',
        'previous_school_name',
        'previous_school_year',
        'previous_certificate_number',
        'entry_year',
        'entry_date',
        'status',
        'status_changed_at',
        'current_class_label',
        'current_dormitory_label',
        'photo_path',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected static function booted(): void
    {
        static::creating(function (Student $student): void {
            if (empty($student->public_id)) {
                $student->public_id = (string) Str::ulid();
            }
            $student->nis = trim((string) $student->nis);
            if ($student->nisn !== null) {
                $student->nisn = trim($student->nisn) !== '' ? trim($student->nisn) : null;
            }
        });

        static::updating(function (Student $student): void {
            if ($student->isDirty('public_id')) {
                $student->public_id = (string) $student->getOriginal('public_id');
            }
        });
    }

    protected static function newFactory(): StudentFactory
    {
        return StudentFactory::new();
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
            'birth_date' => 'date',
            'entry_date' => 'date',
            'status_changed_at' => 'datetime',
            'entry_year' => 'integer',
            'previous_school_year' => 'integer',
            'child_order' => 'integer',
            'siblings_count' => 'integer',
        ];
    }

    public function scopeForPortalUser(Builder $query, User $user): Builder
    {
        $student = $user->hasRole('santri');
        $guardian = $user->hasRole('wali-santri');
        if (! $student && ! $guardian) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $scope) use ($student, $guardian, $user): void {
            if ($student) {
                $scope->where('students.user_id', $user->id);
            }
            if ($guardian) {
                $scope->orWhereHas('guardians', fn ($q) => $q->where('guardians.user_id', $user->id)->where('guardians.is_active', true));
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function educationUnit(): BelongsTo
    {
        return $this->belongsTo(EducationUnit::class, 'education_unit_id');
    }

    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(Guardian::class, 'student_guardians', 'student_id', 'guardian_id')
            ->withPivot([
                'id',
                'relationship_type',
                'is_primary_contact',
                'is_financial_responsible',
                'lives_with_guardian',
            ])
            ->withTimestamps();
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(PersonDocument::class, 'documentable');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function enrollments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        $enrollmentClass = \App\Modules\ManajemenAkademik\Models\StudentEnrollment::class;

        if (! class_exists($enrollmentClass)) {
            throw new \RuntimeException('StudentEnrollment model is not available yet.');
        }

        return $this->hasMany($enrollmentClass, 'student_id');
    }

    public function reportCards(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        $reportCardClass = \App\Modules\RaporOnline\Models\ReportCard::class;

        if (! class_exists($reportCardClass)) {
            throw new \RuntimeException('ReportCard model is not available yet.');
        }

        return $this->hasMany($reportCardClass, 'student_id');
    }

    public function convertedApplicant(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        $applicantClass = \App\Modules\PpdbOnline\Models\PpdbApplicant::class;

        if (! class_exists($applicantClass)) {
            throw new \RuntimeException('PpdbApplicant model is not available yet.');
        }

        return $this->hasOne($applicantClass, 'converted_student_id');
    }
}

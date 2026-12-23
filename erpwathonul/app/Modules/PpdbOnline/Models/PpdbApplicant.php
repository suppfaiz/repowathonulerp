<?php

namespace App\Modules\PpdbOnline\Models;

use App\Modules\CoreSystem\Models\User;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\PpdbOnline\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Online admission applicant with hashed tracking PIN, committee selection status, and Phase 2 conversion link.
 */
class PpdbApplicant extends Model
{
    use HasPublicId;
    use SoftDeletes;

    protected $table = 'ppdb_applicants';

    public const STATUS_PENDING = 'pending';

    public const STATUS_NEEDS_REVISION = 'needs_revision';

    public const STATUS_VERIFIED = 'verified';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_WAITLISTED = 'waitlisted';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_LABELS = [
        self::STATUS_PENDING => 'Menunggu Verifikasi Berkas',
        self::STATUS_NEEDS_REVISION => 'Perlu Perbaikan Berkas',
        self::STATUS_VERIFIED => 'Terverifikasi / Seleksi',
        self::STATUS_ACCEPTED => 'Diterima',
        self::STATUS_WAITLISTED => 'Cadangan',
        self::STATUS_REJECTED => 'Ditolak',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'public_id',
        'ppdb_wave_id',
        'education_unit_id',
        'registration_number',
        'tracking_pin_hash',
        'full_name',
        'nickname',
        'nik',
        'nisn',
        'gender',
        'birth_place',
        'birth_date',
        'child_order',
        'siblings_count',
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
        'guardian_name',
        'guardian_relationship',
        'guardian_nik',
        'guardian_phone',
        'guardian_email',
        'guardian_occupation',
        'guardian_address_line',
        'status',
        'review_notes',
        'reviewed_by',
        'reviewed_at',
        'converted_student_id',
        'converted_by',
        'converted_at',
        'submitted_at',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'tracking_pin_hash',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'child_order' => 'integer',
            'siblings_count' => 'integer',
            'previous_school_year' => 'integer',
            'reviewed_at' => 'datetime',
            'converted_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function isConverted(): bool
    {
        return $this->converted_student_id !== null;
    }

    public function wave(): BelongsTo
    {
        return $this->belongsTo(PpdbWave::class, 'ppdb_wave_id');
    }

    public function educationUnit(): BelongsTo
    {
        return $this->belongsTo(EducationUnit::class, 'education_unit_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(PpdbApplicantDocument::class, 'ppdb_applicant_id')->orderBy('id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function convertedStudent(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'converted_student_id');
    }

    public function converter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'converted_by');
    }
}

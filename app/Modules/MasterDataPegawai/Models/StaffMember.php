<?php

namespace App\Modules\MasterDataPegawai\Models;

use App\Modules\CoreSystem\Models\User;
use App\Modules\MasterDataSantri\Models\PersonDocument;
use Database\Factories\StaffMemberFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Unified personnel profile supporting teachers, administrative employees, and dual-role staff.
 */
class StaffMember extends Model
{
    /** @use HasFactory<StaffMemberFactory> */
    use HasFactory;
    use SoftDeletes;

    protected $table = 'staff_members';

    public const PERSONNEL_CATEGORIES = [
        'guru_ustaz' => 'Guru / Ustaz',
        'pegawai_tendik' => 'Pegawai / Tendik',
        'guru_dan_pegawai' => 'Guru & Pegawai (Rangkap)',
    ];

    public const EMPLOYMENT_STATUSES = [
        'tetap' => 'Tetap Yayasan',
        'honorer' => 'Honorer / Tidak Tetap',
        'kontrak' => 'Kontrak',
        'pensiun' => 'Pensiun',
        'nonaktif' => 'Nonaktif',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'public_id',
        'user_id',
        'employee_number',
        'full_name',
        'gender',
        'birth_place',
        'birth_date',
        'nik',
        'phone',
        'email',
        'address',
        'last_education',
        'major_field',
        'personnel_category',
        'employment_status',
        'join_date',
        'photo_path',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected static function booted(): void
    {
        static::creating(function (StaffMember $staff): void {
            if (empty($staff->public_id)) {
                $staff->public_id = (string) Str::ulid();
            }
            if ($staff->employee_number !== null) {
                $staff->employee_number = trim($staff->employee_number) !== '' ? trim($staff->employee_number) : null;
            }
        });

        static::updating(function (StaffMember $staff): void {
            if ($staff->isDirty('public_id')) {
                $staff->public_id = (string) $staff->getOriginal('public_id');
            }
        });
    }

    protected static function newFactory(): StaffMemberFactory
    {
        return StaffMemberFactory::new();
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
            'join_date' => 'date',
        ];
    }

    public function isTeacher(): bool
    {
        return in_array($this->personnel_category, ['guru_ustaz', 'guru_dan_pegawai'], true);
    }

    public function isEmployee(): bool
    {
        return in_array($this->personnel_category, ['pegawai_tendik', 'guru_dan_pegawai'], true);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function teacher(): HasOne
    {
        return $this->hasOne(Teacher::class, 'staff_member_id');
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class, 'staff_member_id');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(PersonDocument::class, 'documentable')->latest('id');
    }
}

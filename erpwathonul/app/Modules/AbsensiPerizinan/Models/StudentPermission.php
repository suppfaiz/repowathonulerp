<?php

namespace App\Modules\AbsensiPerizinan\Models;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\Concerns\HasPublicId;
use App\Modules\MasterDataSantri\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Student leave/exit permission workflow with late-return detection.
 */
class StudentPermission extends Model
{
    use HasPublicId;

    protected $table = 'student_permissions';

    public const PERMISSION_TYPES = ['pulang', 'keluar_kompleks', 'sakit_pulang', 'keperluan_keluarga'];

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_RETURNED = 'returned';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_APPROVED,
        self::STATUS_REJECTED,
        self::STATUS_RETURNED,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'public_id',
        'permission_number',
        'student_id',
        'permission_type',
        'reason',
        'destination',
        'pickup_person_name',
        'pickup_person_phone',
        'departure_at',
        'expected_return_at',
        'actual_returned_at',
        'status',
        'is_late',
        'approval_notes',
        'requested_by',
        'approved_by',
        'return_recorded_by',
        'approved_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'departure_at' => 'datetime',
            'expected_return_at' => 'datetime',
            'actual_returned_at' => 'datetime',
            'approved_at' => 'datetime',
            'is_late' => 'boolean',
        ];
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'Menunggu Persetujuan',
            self::STATUS_APPROVED => 'Disetujui (Keluar)',
            self::STATUS_REJECTED => 'Ditolak',
            self::STATUS_RETURNED => $this->is_late ? 'Sudah Kembali (Terlambat)' : 'Sudah Kembali',
            default => ucfirst((string) $this->status),
        };
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function returnRecorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'return_recorded_by');
    }
}

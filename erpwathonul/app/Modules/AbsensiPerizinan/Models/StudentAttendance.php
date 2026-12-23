<?php

namespace App\Modules\AbsensiPerizinan\Models;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\Concerns\HasPublicId;
use App\Modules\MasterDataSantri\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Deduplicated daily or session student attendance record.
 */
class StudentAttendance extends Model
{
    use HasPublicId;

    protected $table = 'student_attendances';

    public const SESSION_TYPES = ['harian', 'sekolah', 'asrama', 'shalat'];

    public const STATUSES = ['hadir', 'sakit', 'izin', 'alpa'];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'public_id',
        'student_id',
        'attendance_date',
        'session_type',
        'scope_key',
        'status',
        'notes',
        'recorded_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attendance_date' => 'date',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}

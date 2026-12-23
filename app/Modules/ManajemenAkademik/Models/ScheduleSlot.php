<?php

namespace App\Modules\ManajemenAkademik\Models;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\Concerns\HasPublicId;
use App\Modules\MasterDataPegawai\Models\Teacher;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Scheduled weekly timetable slot derived from a TeachingAssignment.
 */
class ScheduleSlot extends Model
{
    use HasPublicId;

    protected $table = 'schedule_slots';

    public const DAYS_OF_WEEK = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Ahad',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'public_id',
        'academic_year_id',
        'semester_id',
        'classroom_id',
        'teaching_assignment_id',
        'teacher_id',
        'subject_id',
        'day_of_week',
        'start_time',
        'end_time',
        'room_label',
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
            'day_of_week' => 'integer',
        ];
    }

    public function getDayLabelAttribute(): string
    {
        return self::DAYS_OF_WEEK[$this->day_of_week] ?? 'Hari '.$this->day_of_week;
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class, 'semester_id');
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'classroom_id');
    }

    public function teachingAssignment(): BelongsTo
    {
        return $this->belongsTo(TeachingAssignment::class, 'teaching_assignment_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'teacher_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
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

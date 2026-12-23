<?php

namespace App\Modules\MasterDataPegawai\Models;

use App\Modules\MasterDataSantri\Models\EducationUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Teaching-specific extension data linked 1:1 to a StaffMember record.
 */
class Teacher extends Model
{
    protected $table = 'teachers';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'staff_member_id',
        'primary_education_unit_id',
        'nuptk',
        'teaching_specialty',
        'certification_status',
        'is_tahfidz_mentor',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_tahfidz_mentor' => 'boolean',
        ];
    }

    public function staffMember(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'staff_member_id');
    }

    public function primaryEducationUnit(): BelongsTo
    {
        return $this->belongsTo(EducationUnit::class, 'primary_education_unit_id');
    }

    public function homeroomClassrooms(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        $classroomClass = \App\Modules\ManajemenAkademik\Models\Classroom::class;

        if (! class_exists($classroomClass)) {
            throw new \RuntimeException('Classroom model is not available yet.');
        }

        return $this->hasMany($classroomClass, 'homeroom_teacher_id');
    }

    public function teachingAssignments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        $assignmentClass = \App\Modules\ManajemenAkademik\Models\TeachingAssignment::class;

        if (! class_exists($assignmentClass)) {
            throw new \RuntimeException('TeachingAssignment model is not available yet.');
        }

        return $this->hasMany($assignmentClass, 'teacher_id');
    }
}

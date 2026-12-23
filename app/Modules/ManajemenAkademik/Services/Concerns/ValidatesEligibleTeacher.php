<?php

namespace App\Modules\ManajemenAkademik\Services\Concerns;

use App\Modules\MasterDataPegawai\Models\Teacher;
use Illuminate\Validation\ValidationException;

/**
 * Validates that an assigned teacher is an active StaffMember eligible for instruction.
 */
trait ValidatesEligibleTeacher
{
    protected function assertEligibleTeacher(int $teacherId, string $errorField = 'teacher_id'): Teacher
    {
        $teacher = Teacher::query()
            ->with('staffMember')
            ->find($teacherId);

        if (! $teacher || ! $teacher->staffMember || $teacher->staffMember->trashed()) {
            throw ValidationException::withMessages([
                $errorField => 'Data guru tidak ditemukan atau sudah diarsipkan.',
            ]);
        }

        if (! $teacher->staffMember->isTeacher()) {
            throw ValidationException::withMessages([
                $errorField => 'SDM yang dipilih bukan kategori Guru / Ustaz sehingga tidak dapat ditugaskan.',
            ]);
        }

        if ($teacher->staffMember->employment_status === 'nonaktif') {
            throw ValidationException::withMessages([
                $errorField => 'Guru berstatus nonaktif tidak dapat ditugaskan sebagai wali kelas maupun pengampu mapel.',
            ]);
        }

        return $teacher;
    }
}

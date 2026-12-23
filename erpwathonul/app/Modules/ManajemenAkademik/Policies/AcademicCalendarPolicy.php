<?php

namespace App\Modules\ManajemenAkademik\Policies;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\AcademicYear;

/**
 * Authorizes viewing and managing academic years and semesters.
 */
class AcademicCalendarPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('academic-years.view');
    }

    public function view(User $user, AcademicYear $academicYear): bool
    {
        return $user->can('academic-years.view');
    }

    public function manage(User $user): bool
    {
        return $user->can('academic-years.manage');
    }
}

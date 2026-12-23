<?php

namespace App\Modules\AbsensiPerizinan\Policies;

use App\Modules\CoreSystem\Models\User;

class StudentAttendancePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('attendance.view');
    }

    public function manage(User $user): bool
    {
        return $user->can('attendance.manage');
    }
}

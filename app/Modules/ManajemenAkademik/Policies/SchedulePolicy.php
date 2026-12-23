<?php

namespace App\Modules\ManajemenAkademik\Policies;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\ScheduleSlot;

/**
 * Authorizes viewing, modifying, and exporting lesson schedules.
 */
class SchedulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('schedules.view');
    }

    public function manage(User $user): bool
    {
        return $user->can('schedules.manage');
    }

    public function export(User $user): bool
    {
        return $user->can('schedules.export');
    }

    public function update(User $user, ScheduleSlot $scheduleSlot): bool
    {
        return $user->can('schedules.manage');
    }

    public function delete(User $user, ScheduleSlot $scheduleSlot): bool
    {
        return $user->can('schedules.manage');
    }
}

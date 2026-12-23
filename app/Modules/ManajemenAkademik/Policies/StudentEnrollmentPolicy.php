<?php

namespace App\Modules\ManajemenAkademik\Policies;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\StudentEnrollment;

/**
 * Authorizes viewing, placing, transferring, and self-scoping student enrollments.
 */
class StudentEnrollmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('enrollments.view');
    }

    public function manage(User $user): bool
    {
        return $user->can('enrollments.manage');
    }

    public function view(User $user, StudentEnrollment $enrollment): bool
    {
        if (! $user->can('enrollments.view')) {
            return false;
        }

        if ($user->hasRole('santri') && ! $user->hasRole('super-administrator') && ! $user->hasRole('admin-akademik')) {
            return $enrollment->student?->user_id === $user->id;
        }

        if ($user->hasRole('wali-santri') && ! $user->hasRole('super-administrator') && ! $user->hasRole('admin-akademik')) {
            return $enrollment->student()
                ->whereHas('guardians', fn ($q) => $q->where('user_id', $user->id))
                ->exists();
        }

        return true;
    }
}

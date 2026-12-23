<?php

namespace App\Modules\ManajemenAkademik\Policies;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\Curriculum;

/**
 * Authorizes viewing and managing curricula and subjects.
 */
class CurriculumPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('curricula.view');
    }

    public function view(User $user, Curriculum $curriculum): bool
    {
        return $user->can('curricula.view');
    }

    public function manage(User $user): bool
    {
        return $user->can('curricula.manage');
    }

    public function manageSubjects(User $user): bool
    {
        return $user->can('subjects.manage');
    }
}

<?php

namespace App\Modules\ManajemenAkademik\Policies;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\Classroom;

/**
 * Authorizes viewing and managing classrooms, homeroom teachers, and teaching assignments.
 */
class ClassroomPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('classrooms.view');
    }

    public function view(User $user, Classroom $classroom): bool
    {
        return $user->can('classrooms.view');
    }

    public function create(User $user): bool
    {
        return $user->can('classrooms.manage');
    }

    public function update(User $user, Classroom $classroom): bool
    {
        return $user->can('classrooms.manage');
    }

    public function manageTeachingAssignments(User $user): bool
    {
        return $user->can('teaching-assignments.manage');
    }
}

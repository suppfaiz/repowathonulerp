<?php

namespace App\Modules\RaporOnline\Policies;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\TeachingAssignment;

/**
 * Strictly scopes subject score viewing and entry to active teaching assignments owned by the teacher.
 */
class SubjectScorePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('scores.view');
    }

    public function enterForAssignment(User $user, TeachingAssignment $assignment): bool
    {
        if (! $user->can('scores.enter') || ! $assignment->is_active) {
            return false;
        }

        if ($user->hasAnyRole(['super-administrator', 'administrator-pondok', 'admin-akademik'])) {
            return true;
        }

        $assignment->loadMissing('teacher.staffMember');

        return $assignment->teacher?->staffMember?->user_id === $user->id;
    }
}

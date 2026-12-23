<?php

namespace App\Modules\RaporOnline\Policies;

use App\Modules\CoreSystem\Models\User;
use App\Modules\RaporOnline\Models\GradingScheme;

/**
 * Authorizes viewing and managing grading component/predicate configurations.
 */
class GradingSchemePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('grading-schemes.view');
    }

    public function manage(User $user, ?GradingScheme $gradingScheme = null): bool
    {
        return $user->can('grading-schemes.manage');
    }
}

<?php

namespace App\Modules\ManajemenAsrama\Policies;

use App\Modules\CoreSystem\Models\User;

class DormitoryPlacementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('dormitories.view');
    }

    public function create(User $user): bool
    {
        return $user->can('dormitories.manage');
    }
}

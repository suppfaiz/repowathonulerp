<?php

namespace App\Modules\ManajemenAsrama\Policies;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAsrama\Models\DormitoryBuilding;

class DormitoryBuildingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('dormitories.view');
    }

    public function create(User $user): bool
    {
        return $user->can('dormitories.manage');
    }

    public function update(User $user, DormitoryBuilding $building): bool
    {
        return $user->can('dormitories.manage');
    }
}

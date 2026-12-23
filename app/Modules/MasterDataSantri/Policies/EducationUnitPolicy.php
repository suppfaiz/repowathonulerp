<?php

namespace App\Modules\MasterDataSantri\Policies;

use App\Modules\CoreSystem\Models\User;
use App\Modules\MasterDataSantri\Models\EducationUnit;

class EducationUnitPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('education-units.view');
    }

    public function create(User $user): bool
    {
        return $user->can('education-units.manage');
    }

    public function update(User $user, EducationUnit $unit): bool
    {
        return $user->can('education-units.manage');
    }
}

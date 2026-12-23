<?php

namespace App\Modules\MasterDataSantri\Policies;

use App\Modules\CoreSystem\Models\User;
use App\Modules\MasterDataSantri\Models\Guardian;

class GuardianPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('guardians.view');
    }

    public function view(User $user, Guardian $guardian): bool
    {
        return $user->can('guardians.view');
    }

    public function manage(User $user): bool
    {
        return $user->can('guardians.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('guardians.manage');
    }

    public function update(User $user, Guardian $guardian): bool
    {
        return $user->can('guardians.manage');
    }

    public function delete(User $user, Guardian $guardian): bool
    {
        return $user->can('guardians.manage');
    }
}

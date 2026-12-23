<?php

namespace App\Modules\AbsensiPerizinan\Policies;

use App\Modules\AbsensiPerizinan\Models\StudentPermission;
use App\Modules\CoreSystem\Models\User;

class StudentPermissionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('permissions.view');
    }

    public function create(User $user): bool
    {
        return $user->can('permissions.request');
    }

    public function approve(User $user, StudentPermission $permission): bool
    {
        return $user->can('permissions.approve');
    }
}

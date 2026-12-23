<?php

namespace App\Modules\CoreSystem\Policies;

use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\CoreSystem\Services\AccessControlService;

class RolePolicy
{
    public function __construct(
        private readonly AccessControlService $accessControlService,
    ) {
    }

    public function viewAny(User $user): bool
    {
        return $this->accessControlService->userHasPermission($user, 'roles.view');
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() && $this->accessControlService->userHasPermission($user, 'roles.manage');
    }

    public function delete(User $user, Role $role): bool
    {
        return ! $role->is_system && $this->update($user, $role);
    }

    public function update(User $user, Role $role): bool
    {
        if ($role->is_super_admin) {
            return false;
        }

        return $this->create($user);
    }
}

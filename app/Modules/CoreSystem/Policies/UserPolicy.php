<?php

namespace App\Modules\CoreSystem\Policies;

use App\Modules\CoreSystem\Models\User;
use App\Modules\CoreSystem\Services\AccessControlService;

class UserPolicy
{
    public function __construct(
        private readonly AccessControlService $accessControlService,
    ) {
    }

    public function viewAny(User $actor): bool
    {
        return $this->accessControlService->userHasPermission($actor, 'users.view');
    }

    public function create(User $actor): bool
    {
        return $this->accessControlService->userHasPermission($actor, 'users.create');
    }

    public function update(User $actor, User $target): bool
    {
        if (! $this->accessControlService->userHasPermission($actor, 'users.update')) {
            return false;
        }

        if ($target->isSuperAdmin() && ! $actor->isSuperAdmin()) {
            return false;
        }

        return true;
    }

    public function archive(User $actor, User $target): bool
    {
        return ! $actor->is($target) && ! $target->is_active && $this->deactivate($actor, $target);
    }

    public function deactivate(User $actor, User $target): bool
    {
        if (! $this->accessControlService->userHasPermission($actor, 'users.deactivate')) {
            return false;
        }

        if ($target->isSuperAdmin() && ! $actor->isSuperAdmin()) {
            return false;
        }

        return true;
    }
}

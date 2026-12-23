<?php

namespace App\Modules\SystemSettingsAudit\Policies;

use App\Modules\CoreSystem\Models\User;
use App\Modules\CoreSystem\Services\AccessControlService;

class SettingPolicy
{
    public function __construct(
        private readonly AccessControlService $accessControlService,
    ) {
    }

    public function viewAny(User $user): bool
    {
        return $this->accessControlService->userHasPermission($user, 'settings.view');
    }

    public function update(User $user): bool
    {
        return $this->accessControlService->userHasPermission($user, 'settings.update');
    }
}

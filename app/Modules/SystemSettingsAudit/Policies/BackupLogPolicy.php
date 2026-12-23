<?php

namespace App\Modules\SystemSettingsAudit\Policies;

use App\Modules\CoreSystem\Models\User;
use App\Modules\CoreSystem\Services\AccessControlService;

class BackupLogPolicy
{
    public function __construct(
        private readonly AccessControlService $accessControlService,
    ) {
    }

    public function viewAny(User $user): bool
    {
        return $this->accessControlService->userHasPermission($user, 'backups.view');
    }

    public function run(User $user): bool
    {
        return $this->accessControlService->userHasPermission($user, 'backups.run');
    }

    public function download(User $user): bool
    {
        return $this->accessControlService->userHasPermission($user, 'backups.download');
    }
}

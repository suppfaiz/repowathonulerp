<?php

namespace App\Modules\SystemSettingsAudit\Policies;

use App\Modules\CoreSystem\Models\User;
use App\Modules\CoreSystem\Services\AccessControlService;

class AuditLogPolicy
{
    public function __construct(
        private readonly AccessControlService $accessControlService,
    ) {
    }

    public function viewAny(User $user): bool
    {
        return $this->accessControlService->userHasPermission($user, 'audit-logs.view');
    }
}

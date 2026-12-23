<?php

namespace App\Modules\CoreSystem\Http\Requests\User;

use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use Illuminate\Auth\Access\AuthorizationException;

class UpdateUserRequest extends UserProfileRequest
{
    public function authorize(): bool
    {
        /** @var User|null $actor */
        $actor = $this->user();
        $target = $this->route('user');

        if ($actor === null || ! $target instanceof User || ! $actor->can('update', $target)) {
            return false;
        }

        $roleIds = array_map('intval', (array) $this->input('role_ids', []));
        if (! $actor->isSuperAdmin() && $roleIds !== []) {
            $assignsSuperAdmin = Role::query()
                ->whereIn('id', $roleIds)
                ->where('is_super_admin', true)
                ->exists();

            if ($assignsSuperAdmin) {
                app(AuditLogService::class)->record(
                    event: 'security.privilege_escalation_blocked',
                    module: 'users',
                    description: "Percobaan eskalasi peran Super Administrator diblokir untuk {$actor->username}",
                    actor: $actor,
                    auditableType: User::class,
                    auditableId: (string) $target->id,
                );

                return false;
            }
        }

        return true;
    }

    protected function failedAuthorization(): void
    {
        throw new AuthorizationException('Anda tidak memiliki otoritas untuk memperbarui pengguna atau peran ini.');
    }

    public function rules(): array
    {
        return parent::rules() + [
            'expected_updated_at' => ['nullable', 'string'],
        ];
    }
}

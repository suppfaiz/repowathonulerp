<?php

namespace App\Modules\CoreSystem\Http\Requests\User;

use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends UserProfileRequest
{
    public function authorize(): bool
    {
        /** @var User|null $actor */
        $actor = $this->user();
        if ($actor === null || ! $actor->can('create', User::class)) {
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
                );

                return false;
            }
        }

        return true;
    }

    protected function failedAuthorization(): void
    {
        throw new AuthorizationException('Anda tidak memiliki otoritas untuk membuat pengguna dengan peran yang dipilih.');
    }

    public function rules(): array
    {
        return parent::rules() + [
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
            'is_active' => ['nullable', 'boolean'],
            'must_change_password' => ['nullable', 'boolean'],
        ];
    }
}

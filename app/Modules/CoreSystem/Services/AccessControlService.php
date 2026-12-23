<?php

namespace App\Modules\CoreSystem\Services;

use App\Modules\CoreSystem\Models\Permission;
use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Resolves multi-role RBAC permissions with immediate version-based cache invalidation.
 */
class AccessControlService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @return array{is_super_admin: bool, permissions: list<string>, roles: list<string>}
     */
    public function getAccessProfile(User $user): array
    {
        $cacheKey = "rbac:scoped:user:{$user->id}:v{$user->permission_version}";

        // The menu and policy checks share one read per user/version in this request.
        return Cache::memo()->remember($cacheKey, now()->addMinutes(60), function () use ($user): array {
            $roles = $user->roles()->with('permissions:id,slug')->get();
            $isSuperAdmin = $roles->contains('is_super_admin', true);

            $permissions = $isSuperAdmin
                ? Permission::query()->pluck('slug')->all()
                : $roles
                    ->flatMap(fn (Role $role) => $role->isPortalRole()
                        ? $role->permissions->pluck('slug')->intersect(Role::PORTAL_PERMISSIONS)
                        : $role->permissions->pluck('slug'))
                    ->unique()
                    ->values()
                    ->all();

            return [
                'is_super_admin' => $isSuperAdmin,
                'permissions' => array_values($permissions),
                'roles' => $roles->pluck('slug')->values()->all(),
            ];
        });
    }

    public function userHasPermission(User $user, string $permissionSlug): bool
    {
        if (! $user->is_active || $user->trashed()) {
            return false;
        }

        $profile = $this->getAccessProfile($user);

        if ($profile['is_super_admin']) {
            return true;
        }

        return in_array($permissionSlug, $profile['permissions'], true);
    }

    /**
     * @param  list<int>  $permissionIds
     */
    public function updateRolePermissions(Role $role, array $permissionIds, User $actor): void
    {
        if ($role->is_super_admin) {
            throw new InvalidArgumentException('Super Administrator retains full system permissions and cannot be restricted.');
        }

        DB::transaction(function () use ($role, $permissionIds, $actor): void {
            $oldSlugs = $role->permissions()->orderBy('slug')->pluck('slug')->all();

            $validIds = Permission::query()
                ->whereIn('id', $permissionIds)
                ->pluck('id')
                ->all();

            $syncData = [];
            $now = now();
            foreach ($validIds as $permissionId) {
                $syncData[$permissionId] = ['created_at' => $now];
            }

            $role->permissions()->sync($syncData);
            $newSlugs = $role->permissions()->orderBy('slug')->pluck('slug')->all();

            $this->bumpPermissionVersionForRole($role);

            $this->auditLogService->record(
                event: 'role.permissions_updated',
                module: 'rbac',
                description: "Updated permissions for role {$role->name} ({$role->slug})",
                actor: $actor,
                auditableType: Role::class,
                auditableId: (string) $role->id,
                oldValues: ['permissions' => $oldSlugs],
                newValues: ['permissions' => $newSlugs],
            );
        });
    }

    /**
     * @param  list<int>  $userIds
     */
    public function bumpPermissionVersionForUsers(array $userIds): void
    {
        if ($userIds === []) {
            return;
        }

        User::withTrashed()
            ->whereIn('id', $userIds)
            ->increment('permission_version');
    }

    public function bumpPermissionVersionForRole(Role $role): void
    {
        $userIds = DB::table('role_user')
            ->where('role_id', $role->id)
            ->pluck('user_id')
            ->all();

        $this->bumpPermissionVersionForUsers($userIds);
    }
}

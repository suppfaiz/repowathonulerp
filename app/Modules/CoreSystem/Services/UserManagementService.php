<?php

namespace App\Modules\CoreSystem\Services;

use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Coordinates user creation, multi-role assignment, concurrency checks, and lockout protection.
 */
class UserManagementService
{
    public function __construct(
        private readonly AccessControlService $accessControlService,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): User
    {
        return DB::transaction(function () use ($data, $actor): User {
            $roleIds = array_values(array_unique(array_map('intval', $data['role_ids'])));
            $this->assertNoUnauthorizedEscalation($roleIds, $actor);

            $user = User::query()->create([
                'public_id' => (string) Str::ulid(),
                'name' => trim((string) $data['name']),
                'username' => strtolower(trim((string) $data['username'])),
                'email' => isset($data['email']) && $data['email'] !== '' ? strtolower(trim((string) $data['email'])) : null,
                'phone' => $data['phone'] ?? null,
                'password' => Hash::make((string) $data['password']),
                'is_active' => (bool) ($data['is_active'] ?? true),
                'must_change_password' => (bool) ($data['must_change_password'] ?? true),
                'email_verified_at' => now(),
            ]);

            $syncPayload = [];
            $now = now();
            foreach ($roleIds as $roleId) {
                $syncPayload[$roleId] = ['created_at' => $now];
            }
            $user->roles()->sync($syncPayload);

            $this->auditLogService->record(
                event: 'user.created',
                module: 'users',
                description: "Membuat akun pengguna {$user->name} ({$user->username})",
                actor: $actor,
                auditableType: User::class,
                auditableId: (string) $user->id,
                newValues: [
                    'username' => $user->username,
                    'email' => $user->email,
                    'is_active' => $user->is_active,
                    'roles' => $user->roles()->pluck('slug')->all(),
                ],
            );

            return $user;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $target, array $data, User $actor): User
    {
        return DB::transaction(function () use ($target, $data, $actor): User {
            /** @var User $locked */
            $locked = User::query()->whereKey($target->id)->lockForUpdate()->firstOrFail();

            if (! empty($data['expected_updated_at'])) {
                $current = $locked->updated_at?->toIso8601String();
                if ($current !== null && $current !== $data['expected_updated_at']) {
                    throw ValidationException::withMessages([
                        'expected_updated_at' => 'Data pengguna ini baru saja diubah oleh administrator lain. Muat ulang halaman sebelum menyimpan.',
                    ]);
                }
            }

            $roleIds = array_values(array_unique(array_map('intval', $data['role_ids'])));
            $this->assertNoUnauthorizedEscalation($roleIds, $actor);

            if ($locked->isSuperAdmin()) {
                $retainsSuperAdmin = Role::query()
                    ->whereIn('id', $roleIds)
                    ->where('is_super_admin', true)
                    ->exists();

                if (! $retainsSuperAdmin && $this->countActiveSuperAdmins($locked->id) === 0) {
                    throw new RuntimeException('Tidak dapat mencabut peran Super Administrator dari satu-satunya Super Administrator aktif.');
                }
            }

            $oldSnapshot = [
                'name' => $locked->name,
                'username' => $locked->username,
                'email' => $locked->email,
                'phone' => $locked->phone,
                'roles' => $locked->roles()->pluck('slug')->all(),
            ];

            $locked->update([
                'name' => trim((string) $data['name']),
                'username' => strtolower(trim((string) $data['username'])),
                'email' => isset($data['email']) && $data['email'] !== '' ? strtolower(trim((string) $data['email'])) : null,
                'phone' => $data['phone'] ?? null,
            ]);

            $syncPayload = [];
            $now = now();
            foreach ($roleIds as $roleId) {
                $syncPayload[$roleId] = ['created_at' => $now];
            }
            $locked->roles()->sync($syncPayload);

            $this->accessControlService->bumpPermissionVersionForUsers([$locked->id]);

            $newSnapshot = [
                'name' => $locked->name,
                'username' => $locked->username,
                'email' => $locked->email,
                'phone' => $locked->phone,
                'roles' => $locked->roles()->pluck('slug')->all(),
            ];

            $this->auditLogService->record(
                event: 'user.updated',
                module: 'users',
                description: "Memperbarui data pengguna {$locked->name} ({$locked->username})",
                actor: $actor,
                auditableType: User::class,
                auditableId: (string) $locked->id,
                oldValues: $oldSnapshot,
                newValues: $newSnapshot,
            );

            return $locked->fresh('roles');
        });
    }

    public function toggleActiveStatus(User $target, User $actor): User
    {
        return DB::transaction(function () use ($target, $actor): User {
            /** @var User $locked */
            $locked = User::query()->whereKey($target->id)->lockForUpdate()->firstOrFail();

            if ($locked->is_active && $locked->isSuperAdmin() && $this->countActiveSuperAdmins($locked->id) === 0) {
                throw new RuntimeException('Tidak dapat menonaktifkan satu-satunya Super Administrator aktif.');
            }

            $newStatus = ! $locked->is_active;
            $locked->update(['is_active' => $newStatus]);

            $this->accessControlService->bumpPermissionVersionForUsers([$locked->id]);

            $this->auditLogService->record(
                event: $newStatus ? 'user.activated' : 'user.deactivated',
                module: 'users',
                description: ($newStatus ? 'Mengaktifkan' : 'Menonaktifkan')." akun {$locked->username}",
                actor: $actor,
                auditableType: User::class,
                auditableId: (string) $locked->id,
                oldValues: ['is_active' => ! $newStatus],
                newValues: ['is_active' => $newStatus],
            );

            return $locked;
        });
    }

    public function setArchived(User $target, User $actor, bool $archive): void
    {
        DB::transaction(function () use ($target, $actor, $archive): void {
            $locked = User::withTrashed()->lockForUpdate()->findOrFail($target->id);
            abort_unless($actor->can('archive', $locked), 403);
            abort_if($locked->trashed() === $archive, 409);

            if ($archive) {
                $locked->delete();
            } else {
                $locked->restore();
            }
            $this->accessControlService->bumpPermissionVersionForUsers([$locked->id]);
            $this->auditLogService->record(
                event: $archive ? 'user.archived' : 'user.restored',
                module: 'users',
                description: ($archive ? 'Mengarsipkan' : 'Memulihkan')." akun {$locked->username}",
                actor: $actor,
                auditableType: User::class,
                auditableId: (string) $locked->id,
            );
        });
    }

    public function resetPassword(User $target, string $temporaryPassword, User $actor): void
    {
        DB::transaction(function () use ($target, $temporaryPassword, $actor): void {
            $target->forceFill([
                'password' => Hash::make($temporaryPassword),
                'must_change_password' => true,
            ])->save();

            $this->auditLogService->record(
                event: 'user.password_reset_by_admin',
                module: 'users',
                description: "Mengatur ulang kata sandi sementara untuk {$target->username}",
                actor: $actor,
                auditableType: User::class,
                auditableId: (string) $target->id,
            );
        });
    }

    /**
     * @param  list<int>  $roleIds
     */
    private function assertNoUnauthorizedEscalation(array $roleIds, User $actor): void
    {
        if ($actor->isSuperAdmin()) {
            return;
        }

        $includesSuperAdmin = Role::query()
            ->whereIn('id', $roleIds)
            ->where('is_super_admin', true)
            ->exists();

        if ($includesSuperAdmin) {
            throw new RuntimeException('Hanya Super Administrator yang dapat menetapkan peran Super Administrator.');
        }
    }

    private function countActiveSuperAdmins(int $excludingUserId): int
    {
        return User::query()
            ->where('id', '!=', $excludingUserId)
            ->where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->where('is_super_admin', true))
            ->count();
    }
}

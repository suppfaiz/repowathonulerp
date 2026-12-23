<?php

namespace Tests\Unit;

use App\Modules\CoreSystem\Models\Permission;
use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\CoreSystem\Services\AccessControlService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessControlServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_resolves_union_of_permissions_for_multi_role_user(): void
    {
        $service = app(AccessControlService::class);
        $user = User::factory()->create();

        $guru = Role::query()->where('slug', 'guru-ustaz')->firstOrFail();
        $kepsek = Role::query()->where('slug', 'kepala-sekolah')->firstOrFail();
        $user->roles()->attach([$guru->id, $kepsek->id]);

        $this->assertTrue($service->userHasPermission($user, 'dashboard.view'));
        $this->assertTrue($service->userHasPermission($user, 'users.view'));
        $this->assertFalse($service->userHasPermission($user, 'roles.manage'));
    }

    public function test_permission_cache_invalidates_immediately_when_role_permissions_change(): void
    {
        $service = app(AccessControlService::class);
        $superAdmin = User::factory()->create();
        $superRole = Role::query()->where('slug', 'super-administrator')->firstOrFail();
        $superAdmin->roles()->attach($superRole->id);

        $targetRole = Role::query()->where('slug', 'guru-ustaz')->firstOrFail();
        $user = User::factory()->create();
        $user->roles()->attach($targetRole->id);

        // Prime cache.
        $this->assertFalse($service->userHasPermission($user, 'users.view'));

        // Grant users.view to guru-ustaz.
        $newPermissionIds = Permission::query()
            ->whereIn('slug', ['dashboard.view', 'users.view'])
            ->pluck('id')
            ->all();

        $service->updateRolePermissions($targetRole, $newPermissionIds, $superAdmin);
        $user->refresh();

        $this->assertTrue($service->userHasPermission($user, 'users.view'));
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'role.permissions_updated',
            'actor_id' => $superAdmin->id,
        ]);
    }
}

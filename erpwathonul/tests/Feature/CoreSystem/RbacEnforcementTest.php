<?php

namespace Tests\Feature\CoreSystem;

use App\Modules\CoreSystem\Models\Permission;
use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use Database\Seeders\PondokSettingSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacEnforcementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, PondokSettingSeeder::class]);
    }

    public function test_all_eleven_core_roles_are_seeded_and_visible_to_super_admin(): void
    {
        $this->assertSame(11, Role::query()->count());

        $superAdmin = $this->createUserWithRole('super-administrator');

        $this->actingAs($superAdmin)
            ->get('/system/roles')
            ->assertOk()
            ->assertSee('Super Administrator')
            ->assertSee('Wali Santri')
            ->assertSee('Pengurus Asrama');
    }

    public function test_only_super_administrator_can_edit_role_permissions(): void
    {
        $adminPondok = $this->createUserWithRole('administrator-pondok');
        $guru = $this->createUserWithRole('guru-ustaz');
        $wali = $this->createUserWithRole('wali-santri');

        $targetRole = Role::query()->where('slug', 'guru-ustaz')->firstOrFail();

        // Administrator Pondok can view roles index (has roles.view), but cannot edit permissions.
        $this->actingAs($adminPondok)->get('/system/roles')->assertOk();
        $this->actingAs($adminPondok)->get("/system/roles/{$targetRole->slug}/edit")->assertForbidden();
        $this->actingAs($adminPondok)->put("/system/roles/{$targetRole->slug}", ['permissions' => []])->assertForbidden();

        // Guru & Wali Santri cannot even view roles.
        $this->actingAs($guru)->get('/system/roles')->assertForbidden();
        $this->actingAs($wali)->get('/system/roles')->assertForbidden();
    }

    public function test_super_administrator_can_update_role_permissions_and_cannot_restrict_super_admin_role(): void
    {
        $superAdmin = $this->createUserWithRole('super-administrator');
        $bendaharaRole = Role::query()->where('slug', 'bendahara')->firstOrFail();
        $superAdminRole = Role::query()->where('slug', 'super-administrator')->firstOrFail();

        $dashboardPerm = Permission::query()->where('slug', 'dashboard.view')->firstOrFail();
        $auditPerm = Permission::query()->where('slug', 'audit-logs.view')->firstOrFail();

        $this->actingAs($superAdmin)
            ->put("/system/roles/{$bendaharaRole->slug}", [
                'permissions' => [$dashboardPerm->id, $auditPerm->id],
            ])
            ->assertRedirect('/system/roles');

        $this->assertTrue($bendaharaRole->fresh()->permissions->contains('slug', 'audit-logs.view'));

        // Attempting to restrict Super Administrator is blocked.
        $this->actingAs($superAdmin)
            ->get("/system/roles/{$superAdminRole->slug}/edit")
            ->assertForbidden();

        $this->actingAs($superAdmin)
            ->put("/system/roles/{$superAdminRole->slug}", [
                'permissions' => [$dashboardPerm->id],
            ])
            ->assertForbidden();
    }

    public function test_custom_roles_can_be_managed_without_deleting_assigned_or_core_roles(): void
    {
        $super = $this->createUserWithRole('super-administrator');
        $admin = $this->createUserWithRole('administrator-pondok');
        $data = [
            'name' => 'Petugas Uji', 'slug' => 'petugas-uji',
            'permissions' => [Permission::where('slug', 'dashboard.view')->firstOrFail()->id],
            'is_super_admin' => true,
        ];
        $this->actingAs($admin)->post('/system/roles', $data)->assertForbidden();
        $this->actingAs($super)->post('/system/roles', $data)->assertRedirect('/system/roles');
        $role = Role::where('slug', 'petugas-uji')->firstOrFail();
        $this->assertFalse($role->is_super_admin);
        $this->assertFalse($role->is_system);
        $this->assertTrue($role->permissions->contains('slug', 'dashboard.view'));
        $url = '/system/roles/'.$role->slug;
        $data['name'] = 'Petugas Baru';
        $this->put($url, $data)->assertRedirect('/system/roles');
        $this->assertSame('Petugas Baru', $role->refresh()->name);
        $user = $this->createUserWithRole($role->slug);
        $this->delete($url)->assertSessionHasErrors('role');
        $user->delete();
        $this->delete($url)->assertSessionHasErrors('role');
        $role->users()->detach();
        $this->actingAs($admin)->delete($url)->assertForbidden();
        $this->actingAs($super)->delete('/system/roles/bendahara')->assertForbidden();
        $this->delete($url)->assertRedirect('/system/roles');
        $this->assertDatabaseMissing('roles', ['slug' => 'petugas-uji']);
    }

    private function createUserWithRole(string $slug): User
    {
        $role = Role::query()->where('slug', $slug)->firstOrFail();
        $user = User::factory()->create();
        $user->roles()->attach($role->id);

        return $user;
    }
}

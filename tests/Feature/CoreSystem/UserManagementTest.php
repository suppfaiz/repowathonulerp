<?php

namespace Tests\Feature\CoreSystem;

use App\Modules\CoreSystem\Livewire\UserDirectory;
use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use Database\Seeders\PondokSettingSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, PondokSettingSeeder::class]);
    }

    public function test_administrator_can_create_edit_reset_password_and_deactivate_user(): void
    {
        $admin = $this->createUserWithRole('administrator-pondok');
        $guruRole = Role::query()->where('slug', 'guru-ustaz')->firstOrFail();
        $waliKelasRole = Role::query()->where('slug', 'wali-kelas')->firstOrFail();

        $this->actingAs($admin)
            ->post('/system/users', [
                'name' => 'Ustaz Farhan',
                'username' => 'ustaz.farhan',
                'email' => 'farhan@pesantren.test',
                'phone' => '08123456789',
                'password' => 'Initial#2026',
                'password_confirmation' => 'Initial#2026',
                'is_active' => '1',
                'must_change_password' => '1',
                'role_ids' => [$guruRole->id, $waliKelasRole->id],
            ])
            ->assertRedirect('/system/users');

        $created = User::query()->where('username', 'ustaz.farhan')->firstOrFail();
        $this->assertTrue($created->must_change_password);
        $this->assertCount(2, $created->roles);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'user.created',
            'auditable_id' => (string) $created->id,
        ]);

        // Update with optimistic lock timestamp.
        $this->actingAs($admin)
            ->put("/system/users/{$created->public_id}", [
                'name' => 'Ustaz Farhan M.Pd',
                'username' => 'ustaz.farhan',
                'email' => 'farhan@pesantren.test',
                'phone' => '0812999999',
                'role_ids' => [$guruRole->id],
                'expected_updated_at' => $created->updated_at?->toIso8601String(),
            ])
            ->assertRedirect('/system/users');

        $created->refresh();
        $this->assertSame('Ustaz Farhan M.Pd', $created->name);
        $this->assertCount(1, $created->roles);

        // Admin reset password sets must_change_password = true.
        $this->actingAs($admin)
            ->post("/system/users/{$created->public_id}/reset-password", [
                'temporary_password' => 'TempPass#99',
            ])
            ->assertRedirect();

        $created->refresh();
        $this->assertTrue($created->must_change_password);
        $this->assertTrue(Hash::check('TempPass#99', $created->password));

        // Deactivate user preserves record & audit history.
        $this->actingAs($admin)
            ->patch("/system/users/{$created->public_id}/toggle-status")
            ->assertRedirect();

        $this->assertFalse($created->fresh()->is_active);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'user.deactivated',
            'auditable_id' => (string) $created->id,
        ]);
    }

    public function test_non_super_admin_cannot_create_or_mutate_super_admin_and_last_super_admin_cannot_be_deactivated(): void
    {
        $superAdmin = $this->createUserWithRole('super-administrator');
        $adminPondok = $this->createUserWithRole('administrator-pondok');
        $superRole = Role::query()->where('slug', 'super-administrator')->firstOrFail();

        // Administrator Pondok cannot assign super-administrator.
        $this->actingAs($adminPondok)
            ->post('/system/users', [
                'name' => 'Escalated User',
                'username' => 'escalated.user',
                'email' => 'escalated@pesantren.test',
                'password' => 'Secret#2026',
                'password_confirmation' => 'Secret#2026',
                'role_ids' => [$superRole->id],
            ])
            ->assertForbidden();

        // Administrator Pondok cannot edit/deactivate an existing Super Administrator.
        $this->actingAs($adminPondok)
            ->get("/system/users/{$superAdmin->public_id}/edit")
            ->assertForbidden();

        $this->actingAs($adminPondok)
            ->patch("/system/users/{$superAdmin->public_id}/toggle-status")
            ->assertForbidden();

        // Last active Super Administrator cannot deactivate themselves.
        $this->actingAs($superAdmin)
            ->patch("/system/users/{$superAdmin->public_id}/toggle-status")
            ->assertSessionHas('error');

        $this->assertTrue($superAdmin->fresh()->is_active);
    }

    public function test_concurrent_user_edit_with_stale_timestamp_returns_conflict_without_overwriting(): void
    {
        $admin = $this->createUserWithRole('administrator-pondok');
        $guruRole = Role::query()->where('slug', 'guru-ustaz')->firstOrFail();
        $target = $this->createUserWithRole('guru-ustaz');

        $staleTimestamp = $target->updated_at?->subMinutes(5)->toIso8601String();

        $this->actingAs($admin)
            ->put("/system/users/{$target->public_id}", [
                'name' => 'Stale Overwrite',
                'username' => $target->username,
                'email' => $target->email,
                'role_ids' => [$guruRole->id],
                'expected_updated_at' => $staleTimestamp,
            ])
            ->assertSessionHasErrors('expected_updated_at');

        $this->assertNotSame('Stale Overwrite', $target->fresh()->name);
    }

    public function test_user_directory_paginates_and_filters_thousand_plus_users_without_n_plus_one_queries(): void
    {
        $admin = $this->createUserWithRole('administrator-pondok');
        $santriRole = Role::query()->where('slug', 'santri')->firstOrFail();

        $rows = [];
        $now = now();
        for ($i = 1; $i <= 1050; $i++) {
            $rows[] = [
                'public_id' => sprintf('01TESTUSER%016d', $i),
                'name' => "Santri Uji {$i}",
                'username' => "santri.uji.{$i}",
                'email' => "santri{$i}@pesantren.test",
                'password' => '$2y$04$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG',
                'is_active' => true,
                'must_change_password' => false,
                'permission_version' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        foreach (array_chunk($rows, 250) as $chunk) {
            DB::table('users')->insert($chunk);
        }

        $targetUserId = (int) DB::table('users')->where('username', 'santri.uji.1045')->value('id');
        DB::table('role_user')->insert(['role_id' => $santriRole->id, 'user_id' => $targetUserId, 'created_at' => $now]);

        DB::enableQueryLog();
        DB::flushQueryLog();
        $start = microtime(true);

        Livewire::actingAs($admin)
            ->test(UserDirectory::class)
            ->set('search', 'santri.uji.1045')
            ->assertSee('Santri Uji 1045');

        $elapsed = microtime(true) - $start;
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertLessThan(2.0, $elapsed);
        $this->assertLessThan(15, count($queries));
    }

    public function test_account_form_preserves_unchecked_flags_and_checks_normalized_identity(): void
    {
        $admin = $this->createUserWithRole('administrator-pondok');
        $payload = [
            'name' => 'Akun Uji', 'username' => 'Akun.Baru', 'email' => 'Nama@Example.test',
            'role_ids' => [Role::where('slug', 'guru-ustaz')->firstOrFail()->id],
            'password' => 'AkunBaru123', 'password_confirmation' => 'AkunBaru123',
            'is_active' => '0', 'must_change_password' => '0',
        ];
        $this->actingAs($admin)->get('/system/users/create')
            ->assertOk()->assertSee('autocomplete="new-password"', false)
            ->assertSee('name="is_active" value="0"', false)
            ->assertSee('name="must_change_password" value="0"', false);
        $this->post('/system/users', $payload)->assertRedirect('/system/users');
        $created = User::where('username', 'akun.baru')->firstOrFail();
        $this->assertFalse($created->is_active);
        $this->assertFalse($created->must_change_password);
        $this->assertSame('nama@example.test', $created->email);

        $payload['username'] = 'AKUN.BARU';
        unset($payload['role_ids']);
        $this->from('/system/users/create')->post('/system/users', $payload)
            ->assertRedirect('/system/users/create')
            ->assertSessionHasErrors(['username', 'email', 'role_ids'])
            ->assertSessionMissing('_old_input.password');
        $this->get('/system/users/create')->assertOk()
            ->assertSee('Username sudah digunakan')->assertSee('Pilih minimal satu peran');
        $this->assertSame(1, User::where('username', 'akun.baru')->count());
    }

    public function test_production_validation_redirects_back_without_flashing_secrets(): void
    {
        $admin = $this->createUserWithRole('administrator-pondok');
        $user = $this->createUserWithRole('guru-ustaz');
        $this->app->detectEnvironment(fn () => 'production');
        config(['app.debug' => false, 'app.url' => 'https://pondok.test']);
        $this->withSession(['_token' => 'test-session-token'])->withHeader('X-CSRF-TOKEN', 'test-session-token');

        $this->actingAs($admin)->from('https://pondok.test/system/users/create')
            ->post('https://pondok.test/system/users', ['username' => $admin->username, 'password' => 'Invalid'])
            ->assertRedirect('https://pondok.test/system/users/create')
            ->assertSessionHasErrors(['username', 'password', 'role_ids'])
            ->assertSessionMissing('_old_input.password');

        $this->post("https://pondok.test/system/users/{$user->public_id}/reset-password", ['temporary_password' => 'short'])
            ->assertSessionHasErrors('temporary_password')
            ->assertSessionMissing('_old_input.temporary_password');
    }

    public function test_only_inactive_accounts_can_be_archived_and_restored_with_roles_intact(): void
    {
        $admin = $this->createUserWithRole('administrator-pondok');
        $user = $this->createUserWithRole('guru-ustaz');
        $url = '/system/users/'.$user->public_id;
        $this->actingAs($admin)->delete($url)->assertForbidden();
        $this->patch($url.'/toggle-status')->assertRedirect();
        $this->delete($url)->assertRedirect();
        $this->assertSoftDeleted($user);
        $this->get($url.'/edit')->assertNotFound();
        Livewire::test(UserDirectory::class)->set('statusFilter', 'archived')->assertSee($user->username);
        $this->actingAs($this->createUserWithRole('wali-santri'))->patch($url.'/restore')->assertForbidden();
        $this->actingAs($admin)->patch($url.'/restore')->assertRedirect();
        $this->assertFalse($user->refresh()->is_active);
        $this->assertFalse($user->trashed());
        $this->assertTrue($user->hasRole('guru-ustaz'));
        foreach (['user.archived', 'user.restored'] as $event) {
            $this->assertDatabaseHas('audit_logs', ['event' => $event, 'auditable_id' => (string) $user->id]);
        }
    }

    private function createUserWithRole(string $slug): User
    {
        $role = Role::query()->where('slug', $slug)->firstOrFail();
        $user = User::factory()->create();
        $user->roles()->attach($role->id);

        return $user;
    }
}

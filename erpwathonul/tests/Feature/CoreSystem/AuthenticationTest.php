<?php

namespace Tests\Feature\CoreSystem;

use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\SystemSettingsAudit\Models\AuditLog;
use App\Modules\SystemSettingsAudit\Models\Setting;
use Database\Seeders\PondokSettingSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, PondokSettingSeeder::class]);
    }

    public function test_active_user_can_login_with_email_or_username_and_regenerates_session(): void
    {
        $role = Role::query()->where('slug', 'guru-ustaz')->firstOrFail();
        $user = User::factory()->create([
            'username' => 'ustaz.ahmad',
            'email' => 'ahmad@pesantren.test',
        ]);
        $user->roles()->attach($role->id);

        $this->get('/login')->assertOk();
        $initialSessionId = session()->getId();

        $response = $this->post('/login', [
            'login' => 'ustaz.ahmad',
            'password' => 'Password123!',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($initialSessionId, session()->getId());
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $user->id,
            'event' => 'auth.login',
        ]);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $user->id,
            'event' => 'auth.logout',
        ]);
    }

    public function test_invalid_login_shows_generic_error_and_throttles_after_five_attempts(): void
    {
        $user = User::factory()->create(['username' => 'santri.budi']);

        for ($i = 0; $i < 5; $i++) {
            $response = $this->post('/login', [
                'login' => 'santri.budi',
                'password' => 'wrong-password',
            ]);
            $response->assertSessionHasErrors('login');
        }

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'auth.login_failed',
        ]);

        $throttled = $this->post('/login', [
            'login' => 'santri.budi',
            'password' => 'Password123!',
        ]);

        $throttled->assertSessionHasErrors('login');
        $this->assertGuest();
        $this->assertTrue(
            AuditLog::query()->where('event', 'auth.rate_limited')->exists()
        );
    }

    public function test_deactivated_user_cannot_login_or_continue_active_session(): void
    {
        $role = Role::query()->where('slug', 'guru-ustaz')->firstOrFail();
        $user = User::factory()->create(['is_active' => false]);
        $user->roles()->attach($role->id);

        $this->post('/login', [
            'login' => $user->email,
            'password' => 'Password123!',
        ])->assertSessionHasErrors('login');
        $this->assertGuest();

        // Active user gets deactivated mid-session.
        $user->update(['is_active' => true]);
        $this->actingAs($user)->get('/dashboard')->assertOk();

        $user->update(['is_active' => false]);
        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_idle_session_timeout_enforces_configured_pondok_setting(): void
    {
        $role = Role::query()->where('slug', 'guru-ustaz')->firstOrFail();
        $user = User::factory()->create();
        $user->roles()->attach($role->id);

        Setting::query()->where('key', 'security.session_timeout_minutes')->update(['value' => '15']);

        $this->actingAs($user)
            ->withSession(['last_activity_at' => now()->subMinutes(20)->timestamp])
            ->get('/dashboard')
            ->assertRedirect('/login');

        $this->assertGuest();
    }
}

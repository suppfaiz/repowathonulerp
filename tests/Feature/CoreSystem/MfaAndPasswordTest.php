<?php

namespace Tests\Feature\CoreSystem;

use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\CoreSystem\Services\MfaService;
use App\Modules\SystemSettingsAudit\Models\Setting;
use Database\Seeders\PondokSettingSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class MfaAndPasswordTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, PondokSettingSeeder::class]);
    }

    public function test_user_with_mfa_enabled_must_complete_challenge_or_recovery_code(): void
    {
        $role = Role::query()->where('slug', 'administrator-pondok')->firstOrFail();
        $user = User::factory()->create();
        $user->roles()->attach($role->id);

        $mfaService = app(MfaService::class);
        $secret = $mfaService->generateSecret();
        $recoveryCodes = $mfaService->enableMfa($user, $secret);

        $this->post('/login', [
            'login' => $user->username,
            'password' => 'Password123!',
        ])->assertRedirect('/mfa/challenge');

        $this->assertGuest();

        $otp = (new Google2FA())->getCurrentOtp($secret);
        $this->post('/mfa/challenge', ['code' => $otp])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        // Verify recovery code works on subsequent login and cannot be reused.
        $this->post('/logout');
        $this->post('/login', [
            'login' => $user->username,
            'password' => 'Password123!',
        ])->assertRedirect('/mfa/challenge');

        $this->post('/mfa/challenge', ['recovery_code' => $recoveryCodes[0]])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_mandatory_admin_mfa_policy_redirects_admin_to_profile_mfa_setup(): void
    {
        Setting::query()->where('key', 'security.admin_mfa_policy')->update(['value' => 'required_for_admins']);

        $role = Role::query()->where('slug', 'super-administrator')->firstOrFail();
        $admin = User::factory()->create();
        $admin->roles()->attach($role->id);

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertRedirect('/profile/mfa');
    }

    public function test_authenticated_user_can_change_password_and_reset_forced_password(): void
    {
        $role = Role::query()->where('slug', 'guru-ustaz')->firstOrFail();
        $user = User::factory()->create(['must_change_password' => true]);
        $user->roles()->attach($role->id);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertRedirect('/profile/password');

        $this->actingAs($user)
            ->put('/profile/password', [
                'current_password' => 'Password123!',
                'password' => 'NewSecret#2026!',
                'password_confirmation' => 'NewSecret#2026!',
            ])
            ->assertRedirect('/dashboard');

        $user->refresh();
        $this->assertFalse($user->must_change_password);
        $this->assertTrue(Hash::check('NewSecret#2026!', $user->password));
    }

    public function test_password_reset_token_workflow_updates_password(): void
    {
        $user = User::factory()->create(['email' => 'wali@pesantren.test']);
        $token = Password::broker()->createToken($user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => 'wali@pesantren.test',
            'password' => 'ResetPass#2026!',
            'password_confirmation' => 'ResetPass#2026!',
        ])->assertRedirect('/login');

        $user->refresh();
        $this->assertTrue(Hash::check('ResetPass#2026!', $user->password));
    }
}

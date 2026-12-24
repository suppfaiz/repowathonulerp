<?php

namespace Tests\Feature\CoreSystem;

use App\Modules\CoreSystem\Mail\LoginEmailCode;
use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\CoreSystem\Services\EmailCodeService;
use App\Modules\CoreSystem\Services\MfaService;
use App\Modules\SystemSettingsAudit\Services\SettingService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class LoginEmailCodeTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        config(['mail.default' => 'smtp']);
        $this->user = User::factory()->create(['email' => 'wali@example.test']);
    }

    private function enable(): void
    {
        app(SettingService::class)->update([EmailCodeService::SETTING => true], [], $this->user);
    }

    private function login(): void
    {
        $this->post('/login', [
            'login' => $this->user->username, 'password' => 'Password123!', 'remember' => '1',
        ])->assertRedirect('/login/email');
        $this->assertGuest();
    }

    private function code(): string
    {
        return Mail::sent(LoginEmailCode::class)->last()->code;
    }

    public function test_only_correct_credentials_start_an_email_challenge_and_login_requires_the_code(): void
    {
        config(['cache.default' => 'database']);
        $this->enable();
        $this->get('/login')->assertDontSee('name="remember"', false);
        $this->post('/login', ['login' => $this->user->username, 'password' => 'incorrect'])->assertSessionHasErrors('login');
        Mail::assertNothingSent();
        $this->get('/dashboard')->assertRedirect('/login');
        $this->login();
        $this->assertNull($this->user->fresh()->last_login_at);
        Mail::assertSent(LoginEmailCode::class, fn ($mail) => $mail->hasTo($this->user->email) && ! $mail->activation);
        $code = $this->code();
        $this->assertMatchesRegularExpression('/^[0-9]{6}$/', $code);
        Mail::sent(LoginEmailCode::class)->last()->assertSeeInHtml($code);
        $this->get('/login/email')->assertOk()->assertSee('w***@example.test')->assertDontSee($this->user->email);
        $this->post('/login/email', ['email_code' => 'invalid'])->assertSessionHasErrors('email_code')
            ->assertSessionMissing('_old_input.email_code');
        $this->assertGuest();
        $pending = session('email_code.login');
        $this->post('/login/email', ['email_code' => $code])->assertRedirect('/dashboard')
            ->assertSessionMissing('email_code.login')->assertCookieMissing(auth()->guard()->getRecallerName());
        $this->assertAuthenticatedAs($this->user);
        $this->assertNotNull($this->user->fresh()->last_login_at);
        $this->post('/logout');
        $this->withSession(['email_code.login' => $pending])->post('/login/email', ['email_code' => $code])
            ->assertSessionHasErrors('email_code');
        $this->assertGuest();
    }

    public function test_resend_cooldown_replacement_and_expiry(): void
    {
        $this->enable();
        $this->login();
        $old = $this->code();
        $this->from('/login/email')->post('/login/email/resend')->assertSessionHasErrors('email_code');
        Mail::assertSentCount(1);
        $this->travel(61)->seconds();
        $this->post('/login/email/resend')->assertRedirect('/login/email');
        Mail::assertSentCount(2);
        if ($old !== $this->code()) {
            $this->post('/login/email', ['email_code' => $old])->assertSessionHasErrors('email_code');
        }
        $this->travel(301)->seconds();
        $this->post('/login/email', ['email_code' => $this->code()])->assertSessionHasErrors('email_code');
        $this->travel(301)->seconds();
        $this->post('/login/email/resend')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_five_wrong_codes_block_further_attempts(): void
    {
        $this->enable();
        $this->login();
        $code = $this->code();
        $wrong = $code === '123456' ? '654321' : '123456';
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login/email', ['email_code' => $wrong])->assertSessionHasErrors('email_code');
        }
        $this->post('/login/email', ['email_code' => $code])->assertSessionHasErrors('email_code');
        $this->assertGuest();
    }

    public function test_email_change_inactive_account_and_missing_pending_session_block_login(): void
    {
        $this->enable();
        $this->post('/login/email', ['email_code' => '123456'])->assertRedirect('/login');
        $this->login();
        $this->user->update(['is_active' => false]);
        $this->post('/login/email', ['email_code' => $this->code()])->assertRedirect('/login');
        $this->user->update(['is_active' => true, 'email' => 'other@example.test']);
        $this->post('/login/email/resend')->assertRedirect('/login');
        $this->post('/login/email', ['email_code' => $this->code()])->assertRedirect('/login');
        Mail::assertSentCount(1);
        $this->assertGuest();
    }

    public function test_null_email_or_non_delivery_transport_never_allows_login(): void
    {
        $this->enable();
        $this->user->update(['email' => null]);
        $credentials = ['login' => $this->user->username, 'password' => 'Password123!'];
        $this->post('/login', $credentials)->assertSessionHasErrors('login')->assertSessionMissing('email_code.login');
        $this->user->update(['email' => 'wali@example.test']);
        config(['mail.default' => 'log']);
        $this->post('/login', $credentials)->assertSessionHasErrors('login')->assertSessionMissing('email_code.login');
        Mail::assertNothingSent();
        $this->assertGuest();
    }

    public function test_authenticator_still_required_before_email(): void
    {
        $this->enable();
        $mfa = app(MfaService::class);
        $secret = $mfa->generateSecret();
        $mfa->enableMfa($this->user, $secret);
        $this->post('/login', ['login' => $this->user->username, 'password' => 'Password123!'])->assertRedirect('/mfa/challenge');
        Mail::assertNothingSent();
        $this->post('/mfa/challenge', ['code' => (new Google2FA())->getCurrentOtp($secret)])->assertRedirect('/login/email');
        $this->assertGuest();
        $this->post('/login/email', ['email_code' => $this->code()])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($this->user);
    }

    public function test_only_settings_admin_with_a_valid_test_code_can_enable_and_password_is_required_to_disable(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->actingAs($this->user)->post('/system/settings/email-code/send')->assertForbidden();
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('slug', 'super-administrator')->firstOrFail());
        $this->actingAs($admin)->get('/system/settings')->assertOk()->assertSee('Kirim kode uji');
        $this->post('/system/settings/email-code', ['email_code' => '123456'])->assertSessionHasErrors('email_code');
        $this->assertFalse(EmailCodeService::enabled());
        $this->post('/system/settings/email-code/send')->assertRedirect('/system/settings');
        Mail::assertSent(LoginEmailCode::class, fn ($mail) => $mail->activation && $mail->hasTo($admin->email));
        $this->get('/system/settings')->assertSee('Aktifkan untuk semua akun');
        $this->post('/system/settings/email-code', ['email_code' => $this->code()])->assertRedirect('/system/settings');
        $this->assertTrue(EmailCodeService::enabled());
        $this->assertNull($this->user->fresh()->remember_token);
        $this->put('/profile', ['name' => 'Administrator', 'email' => ''])->assertSessionHasErrors('email');
        $this->put('/profile', ['name' => 'Administrator', 'email' => 'new@example.test'])->assertSessionHasErrors('current_password');
        $this->assertSame($admin->email, $admin->fresh()->email);
        $this->delete('/system/settings/email-code', ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->assertTrue(EmailCodeService::enabled());
        $this->delete('/system/settings/email-code', ['current_password' => 'Password123!'])->assertRedirect('/system/settings');
        $this->assertFalse(EmailCodeService::enabled());
    }

    public function test_global_otp_menu_respects_settings_permissions(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->enable();
        $url = route('system.settings.email.edit');
        $this->user->roles()->attach(Role::where('slug', 'wali-santri')->firstOrFail());
        $this->actingAs($this->user)->get('/dashboard')->assertOk()->assertDontSee('OTP Email Global');
        $this->get($url)->assertForbidden();
        $this->delete($url, ['current_password' => 'Password123!'])->assertForbidden();

        $viewer = User::factory()->create();
        $viewer->roles()->attach(Role::where('slug', 'pengasuh')->firstOrFail());
        $this->actingAs($viewer)->get($url)->assertOk()->assertSee('OTP aktif')
            ->assertDontSee('Nonaktifkan OTP untuk semua akun')->assertDontSee('name="current_password"', false);
        $this->delete($url, ['current_password' => 'Password123!'])->assertForbidden();
        $this->assertTrue(EmailCodeService::enabled());
    }

    public function test_global_disable_requires_password_and_preserves_personal_authenticator(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->enable();
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('slug', 'administrator-pondok')->firstOrFail());
        $mfa = app(MfaService::class);
        $mfa->enableMfa($this->user, $mfa->generateSecret());

        $url = route('system.settings.email.edit');
        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee($url)->assertSee('OTP Email Global');
        $this->get($url)->assertOk()->assertSee('OTP aktif')->assertSee('Nonaktifkan OTP untuk semua akun');
        $this->from($url)->delete($url, ['current_password' => 'invalid'])->assertSessionHasErrors('current_password');
        $this->assertTrue(EmailCodeService::enabled());
        $this->from($url)->delete($url, ['current_password' => 'Password123!'])->assertRedirect($url);
        $this->get($url)->assertOk()->assertSee('OTP nonaktif')->assertSee('Kirim kode uji')
            ->assertDontSee('Nonaktifkan OTP untuk semua akun');
        $this->assertFalse(EmailCodeService::enabled());

        $this->post('/logout');
        $this->post('/login', ['login' => $admin->username, 'password' => 'Password123!'])->assertRedirect('/dashboard');
        $this->post('/logout');
        $this->post('/login', ['login' => $this->user->username, 'password' => 'Password123!'])->assertRedirect('/mfa/challenge');
        Mail::assertNothingSent();
    }
}

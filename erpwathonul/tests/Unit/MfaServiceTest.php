<?php

namespace Tests\Unit;

use App\Modules\CoreSystem\Models\User;
use App\Modules\CoreSystem\Services\MfaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class MfaServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_generates_secret_svg_qr_and_verifies_totp_code(): void
    {
        $service = app(MfaService::class);
        $user = User::factory()->create(['email' => 'ustaz@pesantren.test']);

        $secret = $service->generateSecret();
        $this->assertNotEmpty($secret);

        $svg = $service->renderQrSvg($user, $secret, 'PP Wathonul');
        $this->assertStringContainsString('<svg', $svg);

        $validOtp = (new Google2FA())->getCurrentOtp($secret);
        $this->assertTrue($service->verifyCode($secret, $validOtp));
        $this->assertFalse($service->verifyCode($secret, '000000'));
    }

    public function test_enables_mfa_and_consumes_single_use_recovery_codes(): void
    {
        $service = app(MfaService::class);
        $user = User::factory()->create();
        $secret = $service->generateSecret();

        $codes = $service->enableMfa($user, $secret);
        $user->refresh();

        $this->assertCount(8, $codes);
        $this->assertTrue($user->hasMfaEnabled());
        $this->assertDatabaseCount('user_recovery_codes', 8);

        $firstCode = $codes[0];
        $this->assertTrue($service->consumeRecoveryCode($user, $firstCode));
        $this->assertFalse($service->consumeRecoveryCode($user, $firstCode));
    }
}

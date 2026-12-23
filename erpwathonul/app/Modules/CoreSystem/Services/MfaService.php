<?php

namespace App\Modules\CoreSystem\Services;

use App\Modules\CoreSystem\Models\User;
use App\Modules\CoreSystem\Models\UserRecoveryCode;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use App\Modules\SystemSettingsAudit\Services\SettingService;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/**
 * Provides RFC 6238 TOTP MFA enrollment, SVG QR rendering, verification, and recovery codes.
 */
class MfaService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly SettingService $settingService,
    ) {
    }

    public function generateSecret(): string
    {
        return (new Google2FA())->generateSecretKey();
    }

    public function renderQrSvg(User $user, string $secret, ?string $issuer = null): string
    {
        $resolvedIssuer = $issuer ?: (string) $this->settingService->get('pondok.short_name', 'ERP Pondok');
        $accountLabel = $user->email ?: $user->username;

        $otpAuthUrl = (new Google2FA())->getQRCodeUrl(
            $resolvedIssuer,
            $accountLabel,
            $secret
        );

        $renderer = new ImageRenderer(
            new RendererStyle(200),
            new SvgImageBackEnd()
        );

        return (new Writer($renderer))->writeString($otpAuthUrl);
    }

    public function verifyCode(string $secret, string $code): bool
    {
        $sanitized = preg_replace('/\s+/', '', trim($code)) ?? '';
        if (! preg_match('/^\d{6}$/', $sanitized)) {
            return false;
        }

        return (bool) (new Google2FA())->verifyKey($secret, $sanitized, 1);
    }

    /**
     * @return list<string> Plaintext single-use recovery codes shown once to the user
     */
    public function enableMfa(User $user, string $secret): array
    {
        return DB::transaction(function () use ($user, $secret): array {
            $user->forceFill([
                'two_factor_secret' => $secret,
                'two_factor_confirmed_at' => now(),
            ])->save();

            $codes = $this->regenerateRecoveryCodes($user);

            $this->auditLogService->record(
                event: 'auth.mfa_enabled',
                module: 'auth',
                description: "Mengaktifkan autentikasi dua faktor (TOTP) untuk {$user->username}",
                actor: $user,
                auditableType: User::class,
                auditableId: (string) $user->id,
            );

            return $codes;
        });
    }

    /**
     * @return list<string>
     */
    public function regenerateRecoveryCodes(User $user): array
    {
        return DB::transaction(function () use ($user): array {
            $user->recoveryCodes()->delete();

            $plainCodes = [];
            for ($i = 0; $i < 8; $i++) {
                $plain = strtoupper(Str::random(4).'-'.Str::random(4));
                $plainCodes[] = $plain;

                UserRecoveryCode::query()->create([
                    'user_id' => $user->id,
                    'code_hash' => Hash::make($plain),
                ]);
            }

            return $plainCodes;
        });
    }

    public function consumeRecoveryCode(User $user, string $code): bool
    {
        $normalized = strtoupper(trim($code));
        if ($normalized === '') {
            return false;
        }

        $unusedCodes = $user->recoveryCodes()->whereNull('used_at')->get();

        foreach ($unusedCodes as $record) {
            if (Hash::check($normalized, $record->code_hash)) {
                $record->update(['used_at' => now()]);

                $this->auditLogService->record(
                    event: 'auth.mfa_recovery_used',
                    module: 'auth',
                    description: "Kode pemulihan MFA digunakan oleh {$user->username}",
                    actor: $user,
                    auditableType: User::class,
                    auditableId: (string) $user->id,
                );

                return true;
            }
        }

        return false;
    }

    public function disableMfa(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $user->forceFill([
                'two_factor_secret' => null,
                'two_factor_confirmed_at' => null,
            ])->save();

            $user->recoveryCodes()->delete();

            $this->auditLogService->record(
                event: 'auth.mfa_disabled',
                module: 'auth',
                description: "Menonaktifkan MFA TOTP untuk {$user->username}",
                actor: $user,
                auditableType: User::class,
                auditableId: (string) $user->id,
            );
        });
    }

    public function isMfaRequiredForUser(User $user): bool
    {
        $policy = (string) $this->settingService->get('security.admin_mfa_policy', 'optional');

        if ($policy === 'required_for_all') {
            return true;
        }

        if ($policy === 'required_for_admins') {
            return $user->hasAnyRole(['super-administrator', 'administrator-pondok', 'pengasuh']);
        }

        return false;
    }
}

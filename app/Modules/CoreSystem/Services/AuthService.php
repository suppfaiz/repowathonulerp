<?php

namespace App\Modules\CoreSystem\Services;

use App\Modules\CoreSystem\Models\User;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Handles credential verification, failed-login rate limiting, session lifecycle, and audit logging.
 */
class AuthService
{
    private const MAX_ATTEMPTS = 5;

    private const LOCKOUT_SECONDS = 900;

    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly EmailCodeService $emailCodes,
    ) {
    }

    /**
     * Attempt credential verification; returns ['status' => 'authenticated'|'mfa_required'|'email_required', 'user' => User].
     *
     * @return array{status: string, user: User}
     *
     * @throws ValidationException
     */
    public function attemptLogin(string $login, string $password, bool $remember, Request $request): array
    {
        $normalizedLogin = strtolower(trim($login));
        $throttleKey = $this->throttleKey($normalizedLogin, (string) $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            $this->auditLogService->record(
                event: 'auth.rate_limited',
                module: 'auth',
                description: "Percobaan masuk dibatasi sementara untuk {$normalizedLogin}",
                auditableType: User::class,
                newValues: ['login' => $normalizedLogin, 'retry_after_seconds' => $seconds],
            );

            $minutes = max(1, (int) ceil($seconds / 60));
            throw ValidationException::withMessages([
                'login' => "Terlalu banyak percobaan masuk gagal. Silakan coba lagi dalam {$minutes} menit.",
            ]);
        }

        $field = filter_var($normalizedLogin, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $user = User::query()->where($field, $normalizedLogin)->first();

        if ($user === null || ! Hash::check($password, $user->password)) {
            RateLimiter::hit($throttleKey, self::LOCKOUT_SECONDS);

            $this->auditLogService->record(
                event: 'auth.login_failed',
                module: 'auth',
                description: "Gagal masuk untuk identitas {$normalizedLogin}",
                actor: $user,
                auditableType: User::class,
                auditableId: $user ? (string) $user->id : null,
                newValues: ['login' => $normalizedLogin],
            );

            throw ValidationException::withMessages([
                'login' => 'Identitas akun atau kata sandi tidak sesuai.',
            ]);
        }

        if (! $user->is_active || $user->trashed()) {
            RateLimiter::hit($throttleKey, self::LOCKOUT_SECONDS);

            $this->auditLogService->record(
                event: 'auth.login_blocked_inactive',
                module: 'auth',
                description: "Akun nonaktif mencoba masuk: {$user->username}",
                actor: $user,
                auditableType: User::class,
                auditableId: (string) $user->id,
            );

            throw ValidationException::withMessages([
                'login' => 'Identitas akun atau kata sandi tidak sesuai.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        $request->session()->regenerate(true);
        $request->session()->forget(['email_code', 'mfa_pending_user_id', 'mfa_pending_remember', 'mfa_pending_expires_at', 'mfa_pending_fingerprint']);

        if ($user->hasMfaEnabled()) {
            $request->session()->put([
                'mfa_pending_user_id' => $user->id,
                'mfa_pending_fingerprint' => EmailCodeService::fingerprint($user),
                'mfa_pending_remember' => $remember,
                'mfa_pending_expires_at' => now()->addMinutes(10)->timestamp,
            ]);

            return ['status' => 'mfa_required', 'user' => $user];
        }

        return $this->continueLogin($user, $remember, $request);
    }

    /** @return array{status: string, user: User} */
    public function continueLogin(User $user, bool $remember, Request $request): array
    {
        if (EmailCodeService::enabled()) {
            try {
                $this->emailCodes->send($request, $user, EmailCodeService::LOGIN);
            } catch (ValidationException $error) {
                throw ValidationException::withMessages(['login' => $error->errors()['email_code']])
                    ->redirectTo(route('login'));
            }

            return ['status' => 'email_required', 'user' => $user];
        }

        $this->completeLogin($user, $remember, $request);

        return ['status' => 'authenticated', 'user' => $user];
    }

    public function completeLogin(User $user, bool $remember, Request $request): void
    {
        Auth::login($user, $remember);
        $request->session()->regenerate();
        $request->session()->put([
            'last_activity_at' => now()->timestamp,
            'mfa_verified_at' => now()->timestamp,
        ]);

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->saveQuietly();

        $this->auditLogService->record(
            event: 'auth.login',
            module: 'auth',
            description: "Berhasil masuk ke sistem ({$user->username})",
            actor: $user,
            auditableType: User::class,
            auditableId: (string) $user->id,
        );
    }

    public function logout(Request $request): void
    {
        $user = Auth::user();

        if ($user instanceof User) {
            $this->auditLogService->record(
                event: 'auth.logout',
                module: 'auth',
                description: "Keluar dari sistem ({$user->username})",
                actor: $user,
                auditableType: User::class,
                auditableId: (string) $user->id,
            );
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    private function throttleKey(string $login, string $ip): string
    {
        return 'login:'.sha1($login.'|'.$ip);
    }
}

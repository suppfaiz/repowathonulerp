<?php

namespace App\Modules\CoreSystem\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Modules\CoreSystem\Models\User;
use App\Modules\CoreSystem\Services\AuthService;
use App\Modules\CoreSystem\Services\EmailCodeService;
use App\Modules\CoreSystem\Services\MfaService;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MfaChallengeController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
        private readonly MfaService $mfaService,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function create(Request $request): View|RedirectResponse
    {
        if (! $this->hasValidPendingChallenge($request)) {
            return redirect()->route('login');
        }

        return view('modules.core-system.auth.mfa-challenge');
    }

    public function store(Request $request): RedirectResponse
    {
        if (! $this->hasValidPendingChallenge($request)) {
            return redirect()->route('login')
                ->with('error', 'Sesi verifikasi MFA telah kedaluwarsa. Silakan masuk kembali.');
        }

        $request->validate([
            'code' => ['nullable', 'string', 'max:20'],
            'recovery_code' => ['nullable', 'string', 'max:32'],
        ]);

        $user = User::query()->find($request->session()->get('mfa_pending_user_id'));

        if ($user === null || ! $user->is_active || ! $user->hasMfaEnabled()
            || ! hash_equals((string) $request->session()->get('mfa_pending_fingerprint'), EmailCodeService::fingerprint($user))) {
            $request->session()->forget(['mfa_pending_user_id', 'mfa_pending_remember', 'mfa_pending_expires_at', 'mfa_pending_fingerprint']);

            return redirect()->route('login')
                ->with('error', 'Akun tidak valid untuk verifikasi MFA.');
        }

        $code = trim((string) $request->input('code', ''));
        $recoveryCode = trim((string) $request->input('recovery_code', ''));
        $verified = false;

        if ($code !== '' && $user->two_factor_secret !== null) {
            $verified = $this->mfaService->verifyCode($user->two_factor_secret, $code);
        } elseif ($recoveryCode !== '') {
            $verified = $this->mfaService->consumeRecoveryCode($user, $recoveryCode);
        }

        if (! $verified) {
            $this->auditLogService->record(
                event: 'auth.mfa_failed',
                module: 'auth',
                description: "Verifikasi MFA gagal untuk {$user->username}",
                actor: $user,
                auditableType: User::class,
                auditableId: (string) $user->id,
            );

            return back()->withErrors([
                'code' => 'Kode autentikator atau kode pemulihan tidak valid.',
            ]);
        }

        $remember = (bool) $request->session()->pull('mfa_pending_remember', false);
        $request->session()->forget(['mfa_pending_user_id', 'mfa_pending_expires_at', 'mfa_pending_fingerprint']);

        $result = $this->authService->continueLogin($user, $remember, $request);
        if ($result['status'] === 'email_required') {
            return redirect()->route('login.email');
        }

        return redirect()->intended(route('dashboard'));
    }

    private function hasValidPendingChallenge(Request $request): bool
    {
        $userId = $request->session()->get('mfa_pending_user_id');
        $expiresAt = (int) $request->session()->get('mfa_pending_expires_at', 0);

        return $userId !== null && $expiresAt >= now()->timestamp;
    }
}

<?php

namespace App\Modules\CoreSystem\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\CoreSystem\Http\Requests\Profile\UpdatePasswordRequest;
use App\Modules\CoreSystem\Http\Requests\Profile\UpdateProfileRequest;
use App\Modules\CoreSystem\Models\User;
use App\Modules\CoreSystem\Services\MfaService;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(
        private readonly MfaService $mfaService,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function edit(Request $request): View
    {
        /** @var User $user */
        $user = $request->user()->load('roles');

        return view('modules.core-system.profile.edit', [
            'user' => $user,
            'mfaRequired' => $this->mfaService->isMfaRequiredForUser($user),
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $oldValues = $user->only(['name', 'email', 'phone']);

        $user->update($request->safe()->only(['name', 'email', 'phone']));

        $this->auditLogService->record(
            event: 'profile.updated',
            module: 'auth',
            description: "Pengguna {$user->username} memperbarui profil pribadi",
            actor: $user,
            auditableType: User::class,
            auditableId: (string) $user->id,
            oldValues: $oldValues,
            newValues: $user->only(['name', 'email', 'phone']),
        );

        return redirect()->route('profile.edit')->with('success', 'Profil berhasil diperbarui.');
    }

    public function editPassword(Request $request): View
    {
        return view('modules.core-system.profile.password', [
            'user' => $request->user(),
        ]);
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->forceFill([
            'password' => Hash::make((string) $request->validated('password')),
            'must_change_password' => false,
        ])->save();

        $this->auditLogService->record(
            event: 'profile.password_changed',
            module: 'auth',
            description: "Pengguna {$user->username} memperbarui kata sandi",
            actor: $user,
            auditableType: User::class,
            auditableId: (string) $user->id,
        );

        return redirect()->route('dashboard')->with('success', 'Kata sandi berhasil diperbarui.');
    }

    public function editMfa(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $pendingSecret = $request->session()->get('mfa_enrollment_secret');

        if (! $user->hasMfaEnabled() && ! is_string($pendingSecret)) {
            $pendingSecret = $this->mfaService->generateSecret();
            $request->session()->put('mfa_enrollment_secret', $pendingSecret);
        }

        return view('modules.core-system.profile.mfa', [
            'user' => $user,
            'mfaRequired' => $this->mfaService->isMfaRequiredForUser($user),
            'pendingSecret' => $user->hasMfaEnabled() ? null : $pendingSecret,
            'qrSvg' => (! $user->hasMfaEnabled() && is_string($pendingSecret))
                ? $this->mfaService->renderQrSvg($user, $pendingSecret)
                : null,
            'recoveryCodes' => $request->session()->get('mfa_recovery_codes', []),
        ]);
    }

    public function storeMfa(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:20']]);

        /** @var User $user */
        $user = $request->user();
        $secret = $request->session()->get('mfa_enrollment_secret');

        if (! is_string($secret) || ! $this->mfaService->verifyCode($secret, (string) $request->input('code'))) {
            return back()->withErrors(['code' => 'Kode TOTP tidak cocok. Pastikan jam perangkat akurat lalu coba lagi.']);
        }

        $codes = $this->mfaService->enableMfa($user, $secret);
        $request->session()->forget('mfa_enrollment_secret');

        return redirect()->route('profile.mfa.edit')
            ->with('mfa_recovery_codes', $codes)
            ->with('success', 'MFA TOTP berhasil diaktifkan. Simpan kode pemulihan di tempat aman.');
    }

    public function destroyMfa(Request $request): RedirectResponse
    {
        $request->validate(['current_password' => ['required', 'current_password']]);

        /** @var User $user */
        $user = $request->user();

        if ($this->mfaService->isMfaRequiredForUser($user)) {
            return back()->with('error', 'Kebijakan keamanan mewajibkan peran Anda tetap mengaktifkan MFA.');
        }

        $this->mfaService->disableMfa($user);

        return redirect()->route('profile.mfa.edit')
            ->with('success', 'MFA TOTP telah dinonaktifkan.');
    }
}

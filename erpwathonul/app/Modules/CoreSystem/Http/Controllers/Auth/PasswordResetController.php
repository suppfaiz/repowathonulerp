<?php

namespace App\Modules\CoreSystem\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Modules\CoreSystem\Models\User;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function createRequest(): View
    {
        return view('modules.core-system.auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email:rfc', 'max:190']]);

        Password::broker()->sendResetLink($request->only('email'));

        $this->auditLogService->record(
            event: 'auth.password_reset_requested',
            module: 'auth',
            description: 'Permintaan tautan reset kata sandi dikirim jika alamat email terdaftar.',
            newValues: ['email' => strtolower((string) $request->input('email'))],
        );

        return back()->with('status', 'Jika alamat email terdaftar, tautan reset kata sandi telah dikirim.');
    }

    public function createReset(Request $request, string $token): View
    {
        return view('modules.core-system.auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function storeReset(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ]);

        $status = Password::broker()->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'must_change_password' => false,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));

                $this->auditLogService->record(
                    event: 'auth.password_reset_completed',
                    module: 'auth',
                    description: "Kata sandi berhasil direset untuk {$user->username}",
                    actor: $user,
                    auditableType: User::class,
                    auditableId: (string) $user->id,
                );
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => __($status)]);
        }

        return redirect()->route('login')
            ->with('status', 'Kata sandi Anda telah diperbarui. Silakan masuk dengan kata sandi baru.');
    }
}

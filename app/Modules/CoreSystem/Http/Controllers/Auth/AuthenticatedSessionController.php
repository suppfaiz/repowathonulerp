<?php

namespace App\Modules\CoreSystem\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Modules\CoreSystem\Http\Requests\Auth\LoginRequest;
use App\Modules\CoreSystem\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
    ) {
    }

    public function create(): View
    {
        return view('modules.core-system.auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $result = $this->authService->attemptLogin(
            login: (string) $request->validated('login'),
            password: (string) $request->validated('password'),
            remember: $request->boolean('remember'),
            request: $request,
        );

        if ($result['status'] === 'mfa_required') {
            return redirect()->route('mfa.challenge');
        }

        if ($result['status'] === 'email_required') {
            return redirect()->route('login.email');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->authService->logout($request);

        return redirect()->route('login')
            ->with('status', 'Anda telah berhasil keluar dari sistem.');
    }
}

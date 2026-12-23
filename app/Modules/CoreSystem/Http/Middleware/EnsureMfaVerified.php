<?php

namespace App\Modules\CoreSystem\Http\Middleware;

use App\Modules\CoreSystem\Models\User;
use App\Modules\CoreSystem\Services\MfaService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces MFA enrollment when institutional security policy requires it for the user's role.
 */
class EnsureMfaVerified
{
    public function __construct(
        private readonly MfaService $mfaService,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return $next($request);
        }

        if ($request->routeIs('profile.mfa.*', 'logout')) {
            return $next($request);
        }

        if ($this->mfaService->isMfaRequiredForUser($user) && ! $user->hasMfaEnabled()) {
            return redirect()->route('profile.mfa.edit')
                ->with('error', 'Kebijakan keamanan mewajibkan akun Anda mengaktifkan MFA (TOTP) terlebih dahulu.');
        }

        return $next($request);
    }
}

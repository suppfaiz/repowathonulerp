<?php

namespace App\Modules\CoreSystem\Http\Middleware;

use App\Modules\CoreSystem\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Redirects users flagged with must_change_password to update their password before using the ERP.
 */
class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return $next($request);
        }

        if ($user->must_change_password && ! $request->routeIs('profile.password.*', 'logout')) {
            return redirect()->route('profile.password.edit')
                ->with('error', 'Anda wajib mengganti kata sandi sementara sebelum melanjutkan.');
        }

        return $next($request);
    }
}

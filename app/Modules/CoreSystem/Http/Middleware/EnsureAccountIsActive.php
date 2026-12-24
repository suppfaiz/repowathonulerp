<?php

namespace App\Modules\CoreSystem\Http\Middleware;

use App\Modules\CoreSystem\Models\User;
use App\Modules\SystemSettingsAudit\Services\SettingService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ensures the authenticated user remains active and enforces dynamic idle session timeout.
 */
class EnsureAccountIsActive
{
    public function __construct(
        private readonly SettingService $settingService,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->is_active || $user->trashed()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->with('error', 'Akun Anda tidak aktif. Silakan hubungi administrator.');
        }

        $timeoutMinutes = max(5, (int) $this->settingService->get('security.session_timeout_minutes', 120));
        $lastActivity = $request->session()->get('last_activity_at');

        if ($lastActivity !== null && (now()->timestamp - (int) $lastActivity) > ($timeoutMinutes * 60)) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->with('error', 'Sesi Anda telah berakhir karena tidak ada aktivitas. Silakan masuk kembali.');
        }

        // Background inbox refreshes must not keep an unattended admin session alive.
        if (! $request->routeIs('cms.admin.chat.inbox')) {
            $request->session()->put('last_activity_at', now()->timestamp);
        }

        return $next($request);
    }
}

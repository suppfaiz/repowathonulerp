<?php

namespace App\Modules\CoreSystem\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Modules\CoreSystem\Services\AuthService;
use App\Modules\CoreSystem\Services\EmailCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailChallengeController extends Controller
{
    public function __construct(private readonly EmailCodeService $codes)
    {
    }

    public function show(Request $request): View|RedirectResponse
    {
        $user = $this->codes->pending($request, EmailCodeService::LOGIN);
        if (! $user) {
            return $this->expired();
        }

        return view('modules.core-system.auth.email-challenge', [
            'email' => EmailCodeService::maskedEmail($user),
        ]);
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $this->codes->pending($request, EmailCodeService::LOGIN);
        if (! $user) {
            return $this->expired();
        }
        $this->codes->send($request, $user, EmailCodeService::LOGIN);

        return redirect()->route('login.email')->with('status', 'Kode baru sudah dikirim. Gunakan email terbaru.');
    }

    public function verify(Request $request, AuthService $auth): RedirectResponse
    {
        $user = $this->codes->pending($request, EmailCodeService::LOGIN);
        if (! $user) {
            return $this->expired();
        }
        $this->codes->verify($request, $user, EmailCodeService::LOGIN);
        $auth->completeLogin($user, false, $request);

        return redirect()->intended(route('dashboard'));
    }

    private function expired(): RedirectResponse
    {
        return redirect()->route('login')->with('error', 'Sesi verifikasi berakhir. Silakan masuk kembali.');
    }
}

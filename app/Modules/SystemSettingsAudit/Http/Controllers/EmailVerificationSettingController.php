<?php

namespace App\Modules\SystemSettingsAudit\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\CoreSystem\Services\EmailCodeService;
use App\Modules\SystemSettingsAudit\Models\Setting;
use App\Modules\SystemSettingsAudit\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class EmailVerificationSettingController extends Controller
{
    public function send(Request $request, EmailCodeService $codes): RedirectResponse
    {
        Gate::authorize('update', Setting::class);
        $codes->send($request, $request->user(), EmailCodeService::ACTIVATION);

        return $this->success('Kode uji dikirim ke alamat email akun Anda.');
    }

    public function enable(Request $request, EmailCodeService $codes, SettingService $settings): RedirectResponse
    {
        Gate::authorize('update', Setting::class);
        $codes->verify($request, $request->user(), EmailCodeService::ACTIVATION);

        DB::transaction(function () use ($settings, $request): void {
            $settings->update([EmailCodeService::SETTING => true], [], $request->user());
            // Previously issued "remember me" cookies must not restore a new login.
            DB::table('users')->whereNotNull('remember_token')->update(['remember_token' => null]);
        });

        return $this->success('OTP email diaktifkan untuk semua akun mulai login berikutnya.');
    }

    public function disable(Request $request, SettingService $settings): RedirectResponse
    {
        Gate::authorize('update', Setting::class);
        $request->validate(['current_password' => ['required', 'string', 'current_password']], [
            'current_password.*' => 'Masukkan kata sandi akun Anda yang benar.',
        ]);
        $settings->update([EmailCodeService::SETTING => false], [], $request->user());
        $request->session()->forget('email_code.activation');

        return $this->success('OTP email dinonaktifkan untuk semua akun mulai login berikutnya.');
    }

    private function success(string $message): RedirectResponse
    {
        // Both the dedicated menu and the general settings page host this form.
        $route = url()->previous() === route('system.settings.email.edit')
            ? 'system.settings.email.edit'
            : 'system.settings.edit';

        return redirect()->route($route)->with('success', $message);
    }
}

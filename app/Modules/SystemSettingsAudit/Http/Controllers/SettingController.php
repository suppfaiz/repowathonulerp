<?php

namespace App\Modules\SystemSettingsAudit\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\CoreSystem\Models\User;
use App\Modules\CoreSystem\Services\EmailCodeService;
use App\Modules\SystemSettingsAudit\Http\Requests\UpdateSettingsRequest;
use App\Modules\SystemSettingsAudit\Models\Setting;
use App\Modules\SystemSettingsAudit\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use RuntimeException;

class SettingController extends Controller
{
    public function __construct(
        private readonly SettingService $settingService,
    ) {
    }

    public function edit(EmailCodeService $codes): View
    {
        Gate::authorize('viewAny', Setting::class);

        return view('modules.system-settings-audit.settings.edit', [
            'settings' => $this->settingService->all(),
            'latestUpdatedAt' => $this->settingService->getLatestUpdatedAt(),
        ] + $this->emailOptions($codes));
    }

    public function editEmail(EmailCodeService $codes): View
    {
        Gate::authorize('viewAny', Setting::class);

        return view('modules.system-settings-audit.settings.email', $this->emailOptions($codes));
    }

    private function emailOptions(EmailCodeService $codes): array
    {
        return [
            'emailRequired' => EmailCodeService::enabled(),
            'testingEmail' => $codes->pending(request(), EmailCodeService::ACTIVATION)?->is(request()->user()) ?? false,
            'missingEmails' => User::query()->where('is_active', true)
                ->where(fn ($query) => $query->whereNull('email')->orWhere('email', ''))->count(),
            'canUpdate' => Gate::allows('update', Setting::class),
        ];
    }

    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validated();

        $values = [
            'pondok.name' => $validated['pondok_name'],
            'pondok.short_name' => $validated['pondok_short_name'],
            'pondok.address' => $validated['pondok_address'],
            'pondok.phone' => $validated['pondok_phone'],
            'pondok.email' => $validated['pondok_email'],
            'pondok.motto' => $validated['pondok_motto'] ?? '',
            'pondok.pengasuh_name' => $validated['pondok_pengasuh_name'],
            'pondok.pengasuh_greeting' => $validated['pondok_pengasuh_greeting'] ?? '',
            'pondok.timezone' => $validated['pondok_timezone'],
            'pondok.locale' => $validated['pondok_locale'],
            'security.session_timeout_minutes' => (int) $validated['security_session_timeout_minutes'],
            'security.admin_mfa_policy' => $validated['security_admin_mfa_policy'],
            'backup.enabled' => $request->boolean('backup_enabled'),
            'backup.retention_days' => (int) $validated['backup_retention_days'],
            'backup.schedule_time' => $validated['backup_schedule_time'],
        ];

        $files = [
            'branding.logo_path' => $request->file('logo'),
            'branding.favicon_path' => $request->file('favicon'),
        ];

        try {
            $this->settingService->update(
                values: $values,
                files: $files,
                actor: $actor,
                expectedUpdatedAt: $validated['expected_updated_at'] ?? null,
                remove: [
                    'branding.logo_path' => $request->boolean('remove_logo'),
                    'branding.favicon_path' => $request->boolean('remove_favicon'),
                ],
            );
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('system.settings.edit')
            ->with('success', 'Pengaturan pondok pesantren berhasil diperbarui.');
    }
}

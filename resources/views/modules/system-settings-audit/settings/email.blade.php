<x-layouts.app title="OTP Email Global" :breadcrumbs="[['label' => 'Sistem & Keamanan'], ['label' => 'Pengaturan Pondok', 'url' => route('system.settings.edit')], ['label' => 'OTP Email Global']]">
    <div class="mx-auto max-w-3xl space-y-5">
        <h1 class="hidden text-xl font-bold text-pondok-900 lg:block">OTP Email Global</h1>
        @if (! $testingEmail && $errors->has('email_code'))
            <p role="alert" class="text-sm text-[#DC2626]">{{ $errors->first('email_code') }}</p>
        @endif
        @include('modules.system-settings-audit.settings.email-verification')
    </div>
</x-layouts.app>

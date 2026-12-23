<x-layouts.guest title="Masuk Sistem" heading="Masuk ke akun Anda" description="Gunakan email atau username yang terdaftar.">
    <form method="POST" action="{{ route('login.store') }}">
        @csrf
        <x-ui.form-field label="Email atau username" name="login" required>
            <div class="guest-input">
                <x-icon name="user" />
                <input
                    id="login"
                    name="login"
                    type="text"
                    value="{{ old('login') }}"
                    autocomplete="username"
                    autocapitalize="none"
                    spellcheck="false"
                    required
                    placeholder="Email atau username"
                >
            </div>
        </x-ui.form-field>
        <x-auth.password />

        <div class="guest-options">
            @if (app(\App\Modules\SystemSettingsAudit\Services\SettingService::class)->get('security.require_email_code'))
                <span>Verifikasi email wajib</span>
            @else
                <label>
                    <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                    Ingat saya
                </label>
            @endif
            <a href="{{ route('password.request') }}">Lupa kata sandi?</a>
        </div>
        <x-ui.button type="submit" size="lg">
            Masuk <x-icon name="arrow-right" class="size-[18px]" />
        </x-ui.button>
    </form>
    <a href="{{ route('home') }}" class="guest-back"><x-icon name="arrow-left" class="size-4" /> Kembali ke website</a>
</x-layouts.guest>

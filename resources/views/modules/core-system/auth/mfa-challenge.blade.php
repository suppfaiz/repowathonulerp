<x-layouts.guest title="Verifikasi MFA" heading="Verifikasi dua faktor" description="Masukkan 6 digit kode dari aplikasi autentikator atau gunakan kode pemulihan.">
    <form method="POST" action="{{ route('mfa.verify') }}">
        @csrf
        <x-ui.form-field label="Kode autentikator" name="code">
            <div class="guest-input">
                <x-icon name="shield-check" />
                <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" placeholder="123456" class="tracking-widest">
            </div>
        </x-ui.form-field>
        <x-ui.form-field label="Kode pemulihan" name="recovery_code">
            <div class="guest-input">
                <x-icon name="key-round" />
                <input id="recovery_code" name="recovery_code" type="text" placeholder="XXXX-XXXX">
            </div>
        </x-ui.form-field>
        <x-ui.button type="submit" size="lg">Verifikasi dan masuk</x-ui.button>
    </form>
    <a href="{{ route('login') }}" class="guest-back"><x-icon name="arrow-left" class="size-4" /> Kembali ke halaman masuk</a>
</x-layouts.guest>

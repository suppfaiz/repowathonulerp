<x-layouts.guest title="Buat Kata Sandi Baru" heading="Atur ulang kata sandi" description="Gunakan minimal 8 karakter dengan kombinasi huruf dan angka.">
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-ui.form-field label="Alamat email" name="email" required>
            <div class="guest-input">
                <x-icon name="mail" />
                <input id="email" name="email" type="email" autocomplete="username" value="{{ old('email', $email) }}" required>
            </div>
        </x-ui.form-field>
        <x-auth.password label="Kata sandi baru" autocomplete="new-password" />
        <x-auth.password name="password_confirmation" label="Konfirmasi kata sandi baru" autocomplete="new-password" />
        <x-ui.button type="submit" size="lg">Simpan kata sandi baru</x-ui.button>
    </form>
</x-layouts.guest>

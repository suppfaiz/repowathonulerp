<x-layouts.guest title="Lupa Kata Sandi" heading="Lupa kata sandi?" description="Masukkan email terdaftar untuk menerima tautan pemulihan kata sandi.">
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <x-ui.form-field label="Alamat email" name="email" required>
            <div class="guest-input">
                <x-icon name="mail" />
                <input id="email" name="email" type="email" autocomplete="email" value="{{ old('email') }}" required placeholder="Alamat email">
            </div>
        </x-ui.form-field>
        <x-ui.button type="submit" size="lg">Kirim tautan pemulihan</x-ui.button>
    </form>
    <a href="{{ route('login') }}" class="guest-back"><x-icon name="arrow-left" class="size-4" /> Kembali ke halaman masuk</a>
</x-layouts.guest>

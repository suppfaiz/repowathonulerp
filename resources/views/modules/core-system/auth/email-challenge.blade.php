<x-layouts.guest title="Verifikasi email" heading="Periksa email Anda" :description="'Kami mengirim kode 6 digit ke '.$email.'. Kode berlaku selama 5 menit.'">
    <form method="POST" action="{{ route('login.email.verify') }}">
        @csrf
        <x-ui.form-field label="Kode verifikasi" name="email_code" required>
            <div class="guest-input">
                <x-icon name="mail" />
                <input id="email_code" name="email_code" type="text" inputmode="numeric" autocomplete="one-time-code"
                    maxlength="6" pattern="[0-9]{6}" class="tracking-widest" placeholder="6 digit kode" autofocus required>
            </div>
        </x-ui.form-field>
        <x-ui.button type="submit" size="lg">Verifikasi dan masuk <x-icon name="arrow-right" class="size-4" /></x-ui.button>
    </form>
    <form method="POST" action="{{ route('login.email.resend') }}" class="text-center text-sm">
        @csrf
        <div x-data="{ seconds: {{ max(0, session('email_code.login.resend_at') - now()->timestamp) }} }"
            x-init="const timer = setInterval(() => { if (seconds > 0) seconds--; else clearInterval(timer) }, 1000)">
            <p>Belum menerima kode? Periksa folder spam.</p>
            <button class="mt-2 font-semibold text-pondok-700 hover:underline disabled:opacity-50"
                :disabled="seconds > 0" x-text="seconds > 0 ? 'Kirim ulang dalam ' + seconds + ' detik' : 'Kirim ulang kode'">Kirim ulang kode</button>
        </div>
    </form>
    <a href="{{ route('login') }}" class="guest-back"><x-icon name="arrow-left" class="size-4" /> Kembali ke halaman masuk</a>
</x-layouts.guest>

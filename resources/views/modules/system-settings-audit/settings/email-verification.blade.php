<x-ui.card title="Verifikasi email saat masuk" :subtitle="$emailRequired ? 'Aktif untuk semua akun' : 'Belum aktif'">
    <div class="space-y-3 text-sm">
        <p>Setiap kali masuk, pengguna harus memasukkan kode dari email setelah kata sandi dan autentikator jika digunakan. Fitur “Ingat saya” akan dinonaktifkan.</p>
        @if ($missingEmails)
            <p class="rounded-lg bg-amber-50 p-3 text-amber-900">
                Ada {{ $missingEmails }} akun aktif tanpa email. Lengkapi alamatnya di Manajemen Pengguna agar mereka bisa masuk saat verifikasi aktif.
            </p>
        @endif
        @if ($canUpdate)
            @if ($emailRequired)
                <form method="POST" action="{{ route('system.settings.email.disable') }}" class="flex flex-wrap items-end gap-3">
                    @csrf
                    @method('DELETE')
                    <x-ui.form-field label="Kata sandi Anda untuk menonaktifkan" name="current_password">
                        <input id="current_password" type="password" name="current_password" autocomplete="current-password" required
                            class="w-full rounded-lg border border-[#E2E8F0] px-3.5 py-2 text-sm">
                    </x-ui.form-field>
                    <x-ui.button type="submit" variant="secondary">Nonaktifkan verifikasi email</x-ui.button>
                </form>
            @elseif (!auth()->user()->email)
                <a class="inline-block font-semibold underline" href="{{ route('profile.edit') }}">Lengkapi email di Profil Saya untuk menerima kode uji</a>
            @else
                <p class="text-[#475569]">Untuk mengaktifkan, verifikasi pengiriman ke <strong>{{ auth()->user()->email }}</strong> dengan kode uji yang berlaku 5 menit.</p>
                @if ($testingEmail)
                    <form method="POST" action="{{ route('system.settings.email.enable') }}" class="flex flex-wrap items-end gap-3">
                        @csrf
                        <x-ui.form-field label="Kode uji" name="email_code">
                            <input id="email_code" name="email_code" type="text" inputmode="numeric" autocomplete="one-time-code"
                                required maxlength="6" pattern="[0-9]{6}" placeholder="6 digit kode"
                                class="w-full rounded-lg border border-[#E2E8F0] px-3.5 py-2 text-sm">
                        </x-ui.form-field>
                        <x-ui.button type="submit">Aktifkan untuk semua akun</x-ui.button>
                    </form>
                @endif
                <form method="POST" action="{{ route('system.settings.email.send') }}">
                    @csrf
                    <x-ui.button type="submit" variant="secondary">
                        <x-icon name="mail" class="size-4" /> {{ $testingEmail ? 'Kirim ulang kode uji' : 'Kirim kode uji' }}
                    </x-ui.button>
                </form>
            @endif
        @endif
    </div>
</x-ui.card>

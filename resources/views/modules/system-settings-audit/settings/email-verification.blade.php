<x-ui.card title="Verifikasi email saat masuk" subtitle="Berlaku untuk semua akun ERP, termasuk administrator dan wali santri.">
    <x-slot:actions>
        <x-ui.badge :variant="$emailRequired ? 'success' : 'neutral'">
            {{ $emailRequired ? 'OTP aktif' : 'OTP nonaktif' }}
        </x-ui.badge>
    </x-slot:actions>
    <div class="space-y-4 text-sm">
        @if ($emailRequired)
            <p>Jika Anda menonaktifkan OTP, sistem tidak akan meminta kode email mulai login berikutnya.</p>
        @else
            <p>Pengguna bisa masuk tanpa kode email. Jika diaktifkan, setiap login memerlukan kode 6 digit dan pilihan “Ingat saya” dinonaktifkan.</p>
        @endif
        <p class="text-[#475569]">Akun yang memakai aplikasi autentikator (TOTP) tetap perlu memasukkan kode dari aplikasi tersebut.</p>
        @if ($missingEmails)
            <p class="rounded-lg bg-amber-50 p-3 text-amber-900">
                Ada {{ $missingEmails }} akun aktif tanpa email. Lengkapi alamatnya di Manajemen Pengguna agar mereka bisa masuk saat verifikasi aktif.
            </p>
        @endif
        @if (! $canUpdate)
            <p class="font-medium text-[#64748B]">Anda hanya memiliki akses untuk melihat pengaturan ini.</p>
        @else
            @if ($emailRequired)
                <form method="POST" action="{{ route('system.settings.email.disable') }}" class="grid flex-wrap items-end gap-3 sm:flex">
                    @csrf
                    @method('DELETE')
                    <x-ui.form-field label="Konfirmasi kata sandi Anda" name="current_password" required>
                        <input id="current_password" type="password" name="current_password" autocomplete="current-password" required
                            class="w-full rounded-lg border border-[#E2E8F0] px-3.5 py-2 text-sm">
                    </x-ui.form-field>
                    <x-ui.button type="submit" variant="danger">Nonaktifkan OTP untuk semua akun</x-ui.button>
                </form>
            @elseif (!auth()->user()->email)
                <a class="inline-block font-semibold underline" href="{{ route('profile.edit') }}">Lengkapi email di Profil Saya untuk menerima kode uji</a>
            @else
                <p class="text-[#475569]">Untuk mengaktifkan, verifikasi pengiriman ke <strong>{{ auth()->user()->email }}</strong> dengan kode uji yang berlaku 5 menit.</p>
                @if ($testingEmail)
                    <form method="POST" action="{{ route('system.settings.email.enable') }}" class="grid flex-wrap items-end gap-3 sm:flex">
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
        @if (request()->routeIs('system.settings.edit'))
            <a wire:navigate href="{{ route('system.settings.email.edit') }}" class="inline-flex items-center gap-2 font-semibold text-pondok-900 hover:underline">
                Buka OTP Email Global <x-icon name="arrow-right" class="size-4" />
            </a>
        @endif
    </div>
</x-ui.card>

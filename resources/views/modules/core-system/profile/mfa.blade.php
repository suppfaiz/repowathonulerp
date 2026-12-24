<x-layouts.app title="Keamanan MFA (TOTP)" :breadcrumbs="[['label' => 'Profil', 'url' => route('profile.edit')], ['label' => 'Keamanan MFA']]">
    <div class="max-w-2xl space-y-6">
        @if (!empty($recoveryCodes))
            <div class="rounded-xl border border-[#BBF7D0] bg-[#DCFCE7]/50 p-5">
                <h3 class="text-sm font-bold text-[#16A34A]">Kode Pemulihan Sekali Pakai</h3>
                <p class="mt-1 text-xs text-[#111827]">Simpan kode di bawah ini di lokasi aman. Kode ini hanya ditampilkan satu kali.</p>
                <div class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-4">
                    @foreach ($recoveryCodes as $code)
                        <code class="rounded-md border border-[#E2E8F0] bg-[#FFFFFF] px-2.5 py-1.5 text-center font-mono text-xs font-semibold text-[#111827]">{{ $code }}</code>
                    @endforeach
                </div>
            </div>
        @endif

        <x-ui.card title="Autentikasi Dua Faktor (TOTP)" subtitle="Lindungi akun Anda menggunakan aplikasi autentikator standar (Google Authenticator, Aegis, Authy).">
            @if ($user->hasMfaEnabled())
                <div class="flex items-center justify-between rounded-lg border border-[#BBF7D0] bg-[#F8FAFC] p-4">
                    <div>
                        <p class="text-sm font-semibold text-[#111827]">Status MFA: Aktif</p>
                        <p class="text-xs text-[#64748B]">Diaktifkan sejak {{ $user->two_factor_confirmed_at?->format('d M Y H:i') }}</p>
                    </div>
                    <x-ui.badge variant="success">Terlindungi</x-ui.badge>
                </div>

                @if (!$mfaRequired)
                    <form method="POST" action="{{ route('profile.mfa.destroy') }}" class="mt-5 space-y-4 border-t border-[#E2E8F0] pt-5">
                        @csrf
                        @method('DELETE')
                        <x-ui.form-field label="Konfirmasi Kata Sandi untuk Menonaktifkan MFA" name="current_password" required>
                            <input id="current_password" name="current_password" type="password" required class="w-full rounded-lg border border-[#E2E8F0] px-3.5 py-2 text-sm focus:border-pondok-900 focus:outline-none">
                        </x-ui.form-field>
                        <x-ui.button type="submit" variant="danger">Nonaktifkan MFA</x-ui.button>
                    </form>
                @else
                    <p class="mt-4 text-xs text-[#64748B]">Kebijakan keamanan pondok mewajibkan peran Anda menjaga MFA tetap aktif.</p>
                @endif
            @else
                <div class="grid gap-6 sm:grid-cols-2">
                    <div class="flex flex-col items-center justify-center rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] p-4">
                        @if ($qrSvg)
                            <div class="rounded-lg bg-[#FFFFFF] p-2 shadow-xs">{!! $qrSvg !!}</div>
                        @endif
                        <p class="mt-3 text-center text-xs text-[#64748B]">Kunci manual:</p>
                        <code class="mt-1 rounded bg-[#FFFFFF] px-2 py-1 font-mono text-xs text-[#111827]">{{ $pendingSecret }}</code>
                    </div>

                    <form method="POST" action="{{ route('profile.mfa.store') }}" class="space-y-4">
                        @csrf
                        <p class="text-xs leading-relaxed text-[#64748B]">
                            Pindai kode QR di samping menggunakan aplikasi autentikator Anda, lalu masukkan 6 digit kode verifikasi untuk mengaktifkan MFA.
                        </p>
                        <x-ui.form-field label="Kode Verifikasi 6 Digit" name="code" required>
                            <input id="code" name="code" type="text" inputmode="numeric" required placeholder="123456" class="w-full rounded-lg border border-[#E2E8F0] px-3.5 py-2 font-mono text-sm tracking-widest focus:border-pondok-900 focus:outline-none">
                        </x-ui.form-field>
                        <x-ui.button type="submit" class="w-full">Aktifkan MFA</x-ui.button>
                    </form>
                </div>
            @endif
        </x-ui.card>
    </div>
</x-layouts.app>

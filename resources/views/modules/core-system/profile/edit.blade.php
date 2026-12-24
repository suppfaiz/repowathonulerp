<x-layouts.app title="Profil Saya" :breadcrumbs="[['label' => 'Profil Saya']]">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#111827]">Profil Pengguna</h1>
            <p class="text-sm text-[#64748B]">Kelola informasi kontak dan status keamanan akun Anda.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('profile.password.edit') }}" class="rounded-lg border border-[#E2E8F0] bg-[#FFFFFF] px-3 py-2 text-xs font-medium text-[#111827] hover:bg-[#F8FAFC]">
                Ubah Kata Sandi
            </a>
            <a href="{{ route('profile.mfa.edit') }}" class="rounded-lg bg-pondok-900 px-3 py-2 text-xs font-medium text-[#FFFFFF] hover:bg-pondok-950">
                Pengaturan MFA
            </a>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <x-ui.card title="Informasi Pribadi" subtitle="Username dan peran dikelola oleh administrator.">
                <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <x-ui.form-field label="Nama Lengkap" name="name" required>
                        <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required class="w-full rounded-lg border border-[#E2E8F0] px-3.5 py-2 text-sm focus:border-pondok-900 focus:outline-none">
                    </x-ui.form-field>

                    <div class="grid gap-4 sm:grid-cols-2">
                        @php($emailRequired = \App\Modules\CoreSystem\Services\EmailCodeService::enabled())
                        <x-ui.form-field label="Email" name="email" :required="$emailRequired">
                            <input id="email" name="email" type="email" @required($emailRequired) value="{{ old('email', $user->email) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3.5 py-2 text-sm focus:border-pondok-900 focus:outline-none">
                        </x-ui.form-field>

                        <x-ui.form-field label="Nomor Telepon / WhatsApp" name="phone">
                            <input id="phone" name="phone" type="text" value="{{ old('phone', $user->phone) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3.5 py-2 text-sm focus:border-pondok-900 focus:outline-none">
                        </x-ui.form-field>
                    </div>

                    @if ($emailRequired)
                        <x-ui.form-field label="Kata sandi saat ini" name="current_password" hint="Isi hanya jika Anda mengubah email untuk verifikasi masuk.">
                            <input id="current_password" name="current_password" type="password" autocomplete="current-password"
                                class="w-full rounded-lg border border-[#E2E8F0] px-3.5 py-2 text-sm">
                        </x-ui.form-field>
                    @endif

                    <div class="flex justify-end">
                        <x-ui.button type="submit">Simpan Perubahan</x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        </div>

        <x-ui.card title="Ringkasan Akun">
            <dl class="space-y-3 text-sm">
                <div>
                    <dt class="text-xs text-[#64748B]">Username</dt>
                    <dd class="font-mono font-medium text-[#111827]">{{ $user->username }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-[#64748B]">Peran Terdaftar</dt>
                    <dd class="mt-1 flex flex-wrap gap-1.5">
                        @foreach ($user->roles as $role)
                            <x-ui.badge variant="primary">{{ $role->name }}</x-ui.badge>
                        @endforeach
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-[#64748B]">Autentikasi Dua Faktor (MFA)</dt>
                    <dd class="mt-1">
                        @if ($user->hasMfaEnabled())
                            <x-ui.badge variant="success">Aktif</x-ui.badge>
                        @else
                            <x-ui.badge variant="warning">Belum Aktif</x-ui.badge>
                        @endif
                    </dd>
                </div>
            </dl>
        </x-ui.card>
    </div>
</x-layouts.app>

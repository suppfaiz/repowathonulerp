<x-layouts.app title="Ubah Kata Sandi" :breadcrumbs="[['label' => 'Profil', 'url' => route('profile.edit')], ['label' => 'Ubah Kata Sandi']]">
    <div class="max-w-xl">
        <x-ui.card title="Perbarui Kata Sandi" subtitle="Gunakan minimal 8 karakter yang memadukan huruf dan angka.">
            <form method="POST" action="{{ route('profile.password.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <x-ui.form-field label="Kata Sandi Saat Ini" name="current_password" required>
                    <input id="current_password" name="current_password" type="password" required class="w-full rounded-lg border border-[#E2E8F0] px-3.5 py-2 text-sm focus:border-pondok-900 focus:outline-none">
                </x-ui.form-field>

                <x-ui.form-field label="Kata Sandi Baru" name="password" required>
                    <input id="password" name="password" type="password" required class="w-full rounded-lg border border-[#E2E8F0] px-3.5 py-2 text-sm focus:border-pondok-900 focus:outline-none">
                </x-ui.form-field>

                <x-ui.form-field label="Konfirmasi Kata Sandi Baru" name="password_confirmation" required>
                    <input id="password_confirmation" name="password_confirmation" type="password" required class="w-full rounded-lg border border-[#E2E8F0] px-3.5 py-2 text-sm focus:border-pondok-900 focus:outline-none">
                </x-ui.form-field>

                <div class="flex justify-end gap-2">
                    <a href="{{ route('profile.edit') }}" class="rounded-lg border border-[#E2E8F0] bg-[#FFFFFF] px-4 py-2 text-sm font-medium text-[#111827] hover:bg-[#F8FAFC]">Batal</a>
                    <x-ui.button type="submit">Simpan Kata Sandi</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>

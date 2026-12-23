<x-layouts.app title="Edit Pengguna: {{ $targetUser->name }}" :breadcrumbs="[['label' => 'Manajemen Pengguna', 'url' => route('system.users.index')], ['label' => $targetUser->name]]">
    @include('modules.core-system.users.partials.form')
    <x-ui.card title="Reset kata sandi" subtitle="Pengguna wajib mengganti kata sandi sementara saat masuk berikutnya.">
        <form method="POST" action="{{ route('system.users.reset-password', $targetUser) }}" autocomplete="off" class="flex flex-wrap items-start gap-4">
            @csrf
            <div class="w-full max-w-md">
                <x-ui.form-field label="Kata sandi sementara" name="temporary_password" required hint="Minimal 8 karakter, termasuk huruf dan angka.">
                    <input id="temporary_password" name="temporary_password" type="password" autocomplete="new-password" required minlength="8" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm">
                </x-ui.form-field>
            </div>
            <x-ui.button type="submit" variant="secondary" class="sm:mt-6">Terapkan kata sandi sementara</x-ui.button>
        </form>
    </x-ui.card>
</x-layouts.app>

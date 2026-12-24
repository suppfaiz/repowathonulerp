<x-layouts.app title="Manajemen Pengguna" :breadcrumbs="[['label' => 'Sistem'], ['label' => 'Manajemen Pengguna']]">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#111827]">Manajemen Pengguna</h1>
            <p class="text-sm text-[#64748B]">Nonaktifkan akun untuk mengarsipkannya. Gunakan filter Arsip untuk memulihkan akun.</p>
        </div>

        @can('create', \App\Modules\CoreSystem\Models\User::class)
            <a href="{{ route('system.users.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-pondok-900 px-4 py-2 text-sm font-medium text-[#FFFFFF] hover:bg-pondok-950">
                <x-icon name="plus" class="h-4 w-4" />
                Tambah Pengguna
            </a>
        @endcan
    </div>

    <livewire:core-system.user-directory />
</x-layouts.app>

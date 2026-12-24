<x-layouts.app title="Peran & Hak Akses" :breadcrumbs="[['label' => 'Sistem'], ['label' => 'Peran & Hak Akses']]">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#111827]">Peran & Hak Akses (RBAC)</h1>
            <p class="text-sm text-[#64748B]">Kelola peran dan izin akses modul. Peran bawaan tidak dapat dihapus.</p>
        </div>
        @can('create', \App\Modules\CoreSystem\Models\Role::class)
            <a href="{{ route('system.roles.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-emerald-700 px-4 py-2 text-sm font-medium text-white">
                <x-icon name="plus" class="size-4" /> Tambah Peran
            </a>
        @endcan
    </div>
    <x-ui.form-errors />

    <livewire:core-system.role-table />
</x-layouts.app>

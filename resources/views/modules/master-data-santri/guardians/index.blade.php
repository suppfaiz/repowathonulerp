<x-layouts.app title="Wali Santri" :breadcrumbs="[['label' => 'Master Data'], ['label' => 'Wali Santri']]">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#111827]">Data Orang Tua &amp; Wali Santri</h1>
            <p class="text-sm text-[#64748B]">Kelola profil wali dan relasi multi-anak untuk portal wali santri.</p>
        </div>

        @can('create', \App\Modules\MasterDataSantri\Models\Guardian::class)
            <a href="{{ route('master-data.guardians.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-pondok-900 px-4 py-2 text-sm font-medium text-[#FFFFFF] hover:bg-pondok-950">
                <x-icon name="plus" class="h-4 w-4" />
                Tambah Wali Santri
            </a>
        @endcan
    </div>

    <livewire:master-data-santri.guardian-directory />
</x-layouts.app>

<x-layouts.app title="Data Guru & Pegawai" :breadcrumbs="[['label' => 'Master Data'], ['label' => 'Guru & Pegawai']]">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#111827]">Direktori Guru / Ustaz & Pegawai</h1>
            <p class="text-sm text-[#64748B]">Database SDM terpadu pondok pesantren untuk tenaga pendidik, pembina tahfidz, dan staf kependidikan.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @can('create', \App\Modules\MasterDataPegawai\Models\StaffMember::class)
                <a href="{{ route('master-data.staff.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-pondok-900 px-4 py-2 text-sm font-medium text-[#FFFFFF] hover:bg-pondok-950">
                    <x-icon name="plus" class="h-4 w-4" />
                    Tambah Guru / Pegawai
                </a>
            @endcan
        </div>
    </div>

    <livewire:master-data-pegawai.staff-directory />
</x-layouts.app>

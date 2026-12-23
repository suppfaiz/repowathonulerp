<x-layouts.app title="Tambah Guru / Pegawai" :breadcrumbs="[['label' => 'Master Data'], ['label' => 'Guru & Pegawai', 'url' => route('master-data.staff.index')], ['label' => 'Tambah']]">
    <div>
        <h1 class="text-xl font-bold text-[#111827]">Tambah Data Guru / Ustaz / Pegawai</h1>
        <p class="text-sm text-[#64748B]">Daftarkan tenaga pendidik atau staf kependidikan dan tautkan ke unit penugasan atau akun pengguna jika diperlukan.</p>
    </div>

    <form method="POST" action="{{ route('master-data.staff.store') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf

        @include('modules.master-data-pegawai.staff.partials.form', [
            'staff' => null,
            'units' => $units,
            'availableUsers' => $availableUsers,
        ])

        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('master-data.staff.index') }}" class="rounded-lg border border-[#E2E8F0] bg-[#FFFFFF] px-4 py-2 text-sm font-medium text-[#64748B] hover:bg-[#F8FAFC]">Batal</a>
            <x-ui.button type="submit">Simpan Data SDM</x-ui.button>
        </div>
    </form>
</x-layouts.app>

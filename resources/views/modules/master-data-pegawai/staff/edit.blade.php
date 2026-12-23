<x-layouts.app title="Ubah Guru / Pegawai" :breadcrumbs="[['label' => 'Master Data'], ['label' => 'Guru & Pegawai', 'url' => route('master-data.staff.index')], ['label' => $staff->full_name, 'url' => route('master-data.staff.show', $staff)], ['label' => 'Ubah']]">
    <div>
        <h1 class="text-xl font-bold text-[#111827]">Ubah Data SDM — {{ $staff->full_name }}</h1>
        <p class="text-sm text-[#64748B]">Perubahan identitas atau kategori SDM dilindungi deteksi suntingan bersamaan dan dicatat ke Audit Log.</p>
    </div>

    <form method="POST" action="{{ route('master-data.staff.update', $staff) }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')

        @include('modules.master-data-pegawai.staff.partials.form', [
            'staff' => $staff,
            'units' => $units,
            'availableUsers' => $availableUsers,
        ])

        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('master-data.staff.show', $staff) }}" class="rounded-lg border border-[#E2E8F0] bg-[#FFFFFF] px-4 py-2 text-sm font-medium text-[#64748B] hover:bg-[#F8FAFC]">Batal</a>
            <x-ui.button type="submit">Simpan Perubahan</x-ui.button>
        </div>
    </form>
</x-layouts.app>

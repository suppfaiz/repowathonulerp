<x-layouts.app title="Tambah Santri" :breadcrumbs="[['label' => 'Master Data'], ['label' => 'Data Santri', 'url' => route('master-data.students.index')], ['label' => 'Tambah Santri']]">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#111827]">Tambah Data Santri</h1>
            <p class="text-sm text-[#64748B]">Daftarkan biodata santri baru beserta unit pendidikan dan foto privat.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('master-data.students.store') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @include('modules.master-data-santri.students.partials.form', ['units' => $units, 'availableUsers' => $availableUsers])

        <div class="flex justify-end gap-2">
            <a href="{{ route('master-data.students.index') }}" class="rounded-lg border border-[#E2E8F0] bg-[#FFFFFF] px-4 py-2 text-sm font-medium text-[#111827] hover:bg-[#F8FAFC]">Batal</a>
            <x-ui.button type="submit" variant="primary">Simpan Data Santri</x-ui.button>
        </div>
    </form>
</x-layouts.app>

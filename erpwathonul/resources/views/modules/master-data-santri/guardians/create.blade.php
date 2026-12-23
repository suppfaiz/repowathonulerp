<x-layouts.app title="Tambah Wali Santri" :breadcrumbs="[['label' => 'Master Data'], ['label' => 'Wali Santri', 'url' => route('master-data.guardians.index')], ['label' => 'Tambah']]">
    <h1 class="text-xl font-bold text-[#111827]">Tambah Wali Santri</h1>

    <form method="POST" action="{{ route('master-data.guardians.store') }}" class="space-y-6">
        @csrf
        @include('modules.master-data-santri.guardians.partials.form', ['availableUsers' => $availableUsers])
        <div class="flex justify-end gap-2">
            <a href="{{ route('master-data.guardians.index') }}" class="rounded-lg border border-[#E2E8F0] bg-[#FFFFFF] px-4 py-2 text-sm font-medium text-[#111827]">Batal</a>
            <x-ui.button type="submit" variant="primary">Simpan Wali</x-ui.button>
        </div>
    </form>
</x-layouts.app>

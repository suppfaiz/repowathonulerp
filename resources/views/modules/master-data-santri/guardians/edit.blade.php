<x-layouts.app :title="'Edit Wali: '.$guardian->full_name" :breadcrumbs="[['label' => 'Master Data'], ['label' => 'Wali Santri', 'url' => route('master-data.guardians.index')], ['label' => $guardian->full_name, 'url' => route('master-data.guardians.show', $guardian)], ['label' => 'Edit']]">
    <h1 class="text-xl font-bold text-[#111827]">Edit Wali Santri</h1>

    <form method="POST" action="{{ route('master-data.guardians.update', $guardian) }}" class="space-y-6">
        @csrf
        @method('PUT')
        @include('modules.master-data-santri.guardians.partials.form', ['guardian' => $guardian, 'availableUsers' => $availableUsers])
        <div class="flex justify-end gap-2">
            <a href="{{ route('master-data.guardians.show', $guardian) }}" class="rounded-lg border border-[#E2E8F0] bg-[#FFFFFF] px-4 py-2 text-sm font-medium text-[#111827]">Batal</a>
            <x-ui.button type="submit" variant="primary">Simpan Perubahan</x-ui.button>
        </div>
    </form>
</x-layouts.app>

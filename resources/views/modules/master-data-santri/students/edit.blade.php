<x-layouts.app :title="'Edit Santri: '.$student->full_name" :breadcrumbs="[['label' => 'Master Data'], ['label' => 'Data Santri', 'url' => route('master-data.students.index')], ['label' => $student->full_name, 'url' => route('master-data.students.show', $student)], ['label' => 'Edit']]">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#111827]">Edit Data Santri</h1>
            <p class="text-sm text-[#64748B]">ID Permanen: <span class="font-mono">{{ $student->public_id }}</span></p>
        </div>
    </div>

    <form method="POST" action="{{ route('master-data.students.update', $student) }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')
        @include('modules.master-data-santri.students.partials.form', ['student' => $student, 'units' => $units, 'availableUsers' => $availableUsers])

        <div class="flex justify-end gap-2">
            <a href="{{ route('master-data.students.show', $student) }}" class="rounded-lg border border-[#E2E8F0] bg-[#FFFFFF] px-4 py-2 text-sm font-medium text-[#111827] hover:bg-[#F8FAFC]">Batal</a>
            <x-ui.button type="submit" variant="primary">Simpan Perubahan</x-ui.button>
        </div>
    </form>
</x-layouts.app>

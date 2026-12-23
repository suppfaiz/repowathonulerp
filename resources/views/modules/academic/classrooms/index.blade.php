<x-layouts.app title="Kelas & Rombel" :breadcrumbs="[['label' => 'Akademik'], ['label' => 'Kelas & Rombel']]">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#111827]">Kelas / Rombongan Belajar</h1>
            <p class="text-sm text-[#64748B]">Kelola kelas per tahun ajaran dan unit pendidikan, wali kelas, serta penugasan guru mengajar.</p>
        </div>
        @can('classrooms.manage')
            <x-ui.button href="{{ route('academic.classrooms.create') }}" variant="primary">
                <x-icon name="plus" class="h-4 w-4" />
                Buat Kelas Baru
            </x-ui.button>
        @endcan
    </div>

    <livewire:manajemen-akademik.classroom-directory />
</x-layouts.app>

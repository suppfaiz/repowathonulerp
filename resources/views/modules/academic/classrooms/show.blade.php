<x-layouts.app :title="$classroom->name" :breadcrumbs="[['label' => 'Akademik'], ['label' => 'Kelas & Rombel', 'route' => 'academic.classrooms.index'], ['label' => $classroom->name]]">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded bg-pondok-100 px-2 py-0.5 font-mono text-xs font-semibold text-pondok-900">{{ $classroom->code }}</span>
                <h1 class="text-xl font-bold text-[#111827]">{{ $classroom->name }}</h1>
                <x-ui.badge variant="info">{{ $classroom->educationUnit?->name }}</x-ui.badge>
                <x-ui.badge variant="neutral">{{ \App\Modules\ManajemenAkademik\Models\Classroom::GENDER_POLICIES[$classroom->gender_policy] ?? $classroom->gender_policy }}</x-ui.badge>
                <x-ui.badge :variant="$classroom->is_active ? 'success' : 'warning'">
                    {{ $classroom->is_active ? 'Aktif' : 'Nonaktif' }}
                </x-ui.badge>
            </div>
            <p class="mt-1 text-sm text-[#64748B]">
                Tahun Ajaran: <span class="font-medium text-[#111827]">{{ $classroom->academicYear?->name }}</span>
                &bull; Tingkat: {{ $classroom->grade_level }}
                &bull; Wali Kelas: <span class="font-medium text-[#111827]">{{ $classroom->homeroomTeacher?->staffMember?->full_name ?? 'Belum ditetapkan' }}</span>
                @if ($classroom->room_name)
                    &bull; Ruang: {{ $classroom->room_name }}
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if (Route::has('academic.schedules.pdf') && auth()->user()->can('schedules.export'))
                <x-ui.button href="{{ route('academic.schedules.pdf', ['classroom_id' => $classroom->id]) }}" variant="secondary">
                    <x-icon name="printer" class="h-4 w-4" />
                    Cetak Jadwal PDF
                </x-ui.button>
            @endif
            @can('classrooms.manage')
                <x-ui.button href="{{ route('academic.classrooms.edit', $classroom) }}" variant="primary">Ubah Kelas &amp; Wali Kelas</x-ui.button>
            @endcan
        </div>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] p-4 text-sm text-[#991B1B]">
            <ul class="list-disc pl-5 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <x-ui.card title="Penugasan Guru Mengajar" subtitle="Guru pengampu dan jumlah jam pelajaran per semester pada kelas ini.">
        @include('modules.academic.classrooms.partials.teaching-assignments')
    </x-ui.card>

    @if (class_exists(\App\Modules\ManajemenAkademik\Livewire\EnrollmentRoster::class) && auth()->user()->can('enrollments.view'))
        <x-ui.card title="Daftar Santri & Penempatan Rombel" subtitle="Kapasitas maksimal {{ $classroom->capacity }} santri.">
            <livewire:manajemen-akademik.enrollment-roster :classroom="$classroom" />
        </x-ui.card>
    @endif

    @if (Route::has('academic.schedules.index') && auth()->user()->can('schedules.view'))
        <x-ui.card title="Ringkasan Jadwal Pelajaran" subtitle="Kelola slot jam pelajaran kelas pada papan jadwal terpadu.">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-sm text-[#475569]">Lihat dan susun jadwal pelajaran mingguan untuk {{ $classroom->name }}.</p>
                <x-ui.button href="{{ route('academic.schedules.index', ['classroom_id' => $classroom->id]) }}" variant="secondary" size="sm">
                    Buka Papan Jadwal
                </x-ui.button>
            </div>
        </x-ui.card>
    @endif
</x-layouts.app>

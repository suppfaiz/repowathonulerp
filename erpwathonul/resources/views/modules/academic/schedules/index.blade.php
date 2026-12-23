<x-layouts.app title="Jadwal Pelajaran" :breadcrumbs="[['label' => 'Akademik'], ['label' => 'Jadwal Pelajaran']]">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#111827]">Jadwal Pelajaran Mingguan</h1>
            <p class="text-sm text-[#64748B]">Susun jadwal per semester dan kelas dengan deteksi otomatis bentrok jam mengajar guru maupun ruang kelas.</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] p-4 text-sm text-[#991B1B]">
            <p class="font-semibold">Jadwal gagal disimpan:</p>
            <ul class="mt-1 list-disc pl-5 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <livewire:manajemen-akademik.schedule-board
        :initial-semester-id="$initialSemesterId"
        :initial-classroom-id="$initialClassroomId"
        :initial-teacher-id="$initialTeacherId"
    />
</x-layouts.app>

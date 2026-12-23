<x-layouts.app title="Input Nilai Guru" :breadcrumbs="[['label' => 'Rapor Online'], ['label' => 'Input Nilai Guru']]">
    <div>
        <h1 class="text-xl font-bold text-[#111827]">Input Nilai Mata Pelajaran Guru / Ustaz</h1>
        <p class="text-sm text-[#64748B]">Menampilkan penugasan mengajar aktif Anda saja. Nilai akhir tertimbang dan predikat dihitung otomatis berdasarkan skema unit.</p>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] p-4 text-sm text-[#991B1B]">
            <p class="font-semibold">Terdapat kesalahan pada pengiriman nilai:</p>
            <ul class="mt-1 list-disc pl-5 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @livewire('rapor-online.grading-sheet', [
        'initialSemesterId' => $initialSemesterId,
        'initialAssignmentPublicId' => $initialAssignmentPublicId,
    ])
</x-layouts.app>

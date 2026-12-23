<x-layouts.app title="Verifikasi &amp; Rapor Santri" :breadcrumbs="[['label' => 'Rapor Online'], ['label' => 'Verifikasi &amp; Rapor']]">
    <div>
        <h1 class="text-xl font-bold text-[#111827]">Verifikasi, Persetujuan, Finalisasi &amp; Publikasi Rapor</h1>
        <p class="text-sm text-[#64748B]">Pantau alur berjenjang rapor per semester dan rombel: Draft Nilai &rarr; Verifikasi Wali Kelas &rarr; Persetujuan Pimpinan &rarr; Finalisasi &rarr; Publikasi.</p>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] p-4 text-sm text-[#991B1B]">
            <p class="font-semibold">Aksi tidak dapat diproses:</p>
            <ul class="mt-1 list-disc pl-5 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @livewire('rapor-online.report-card-directory', [
        'initialSemesterId' => $initialSemesterId,
        'initialClassroomId' => $initialClassroomId,
    ])
</x-layouts.app>

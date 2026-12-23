<x-layouts.app title="Cetak Massal PDF Rapor" :breadcrumbs="[['label' => 'Rapor Online'], ['label' => 'Cetak Massal PDF']]">
    <div>
        <h1 class="text-xl font-bold text-[#111827]">Cetak Massal PDF Rapor (Chunked Batch)</h1>
        <p class="text-sm text-[#64748B]">Memproses paket rapor resmi (berstatus Finalisasi/Publikasi) secara bertahap per potongan kecil santri agar aman pada batas waktu shared hosting cPanel.</p>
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

    @livewire('rapor-online.chunked-pdf-exporter')
</x-layouts.app>

<x-layouts.app title="Data Pendaftar PPDB" :breadcrumbs="[['label' => 'PPDB Online'], ['label' => 'Data Pendaftar']]">
    <div>
        <h1 class="text-xl font-bold text-[#111827]">Manajemen Pendaftar &amp; Seleksi PPDB Online</h1>
        <p class="text-sm text-[#64748B]">Periksa berkas persyaratan privat, tetapkan keputusan kelulusan, dan konversi pendaftar diterima menjadi data Santri Master tanpa duplikasi.</p>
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

    @livewire('ppdb-online.ppdb-applicant-directory')
</x-layouts.app>

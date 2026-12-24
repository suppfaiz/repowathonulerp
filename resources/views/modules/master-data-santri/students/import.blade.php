<x-layouts.app title="Impor Massal Santri" :breadcrumbs="[['label' => 'Master Data'], ['label' => 'Data Santri', 'url' => route('master-data.students.index')], ['label' => 'Impor CSV / Excel']]">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#111827]">Impor Massal Data Santri</h1>
            <p class="text-sm text-[#64748B]">Validasi dua tahap & transaksi atomik: seluruh baris harus valid sebelum data santri disimpan.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('master-data.students.import.template', ['format' => 'xlsx']) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-xs font-medium text-pondok-900 hover:bg-[#F8FAFC]">
                <x-icon name="download" class="h-4 w-4" />
                Unduh Templat Excel (.xlsx)
            </a>
            <a href="{{ route('master-data.students.import.template', ['format' => 'csv']) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-xs font-medium text-pondok-900 hover:bg-[#F8FAFC]">
                <x-icon name="download" class="h-4 w-4" />
                Unduh Templat CSV
            </a>
        </div>
    </div>

    @if (session('import_errors'))
        <div class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] p-4 text-sm text-[#991B1B]">
            <p class="font-semibold">Ditemukan {{ count(session('import_errors')) }} kesalahan validasi (tidak ada data yang tersimpan):</p>
            <ul class="mt-2 max-h-60 list-disc space-y-1 overflow-y-auto pl-5 text-xs">
                @foreach (session('import_errors') as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <x-ui.card title="Unggah Berkas Spreadsheet" subtitle="Mendukung format .xlsx atau .csv (UTF-8), maks 5 MB dan maks 1.000 baris santri per unggahan.">
                <form method="POST" action="{{ route('master-data.students.import.store') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf

                    <div>
                        <label for="spreadsheet" class="mb-1.5 block text-xs font-medium text-[#111827]">Pilih Berkas .xlsx / .csv</label>
                        <input id="spreadsheet" name="spreadsheet" type="file" required accept=".xlsx,.csv" class="w-full rounded-lg border border-[#CBD5E1] px-3 py-2 text-sm" />
                        @error('spreadsheet')
                            <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-end gap-3">
                        <a href="{{ route('master-data.students.index') }}" class="rounded-lg border border-[#E2E8F0] px-4 py-2 text-sm font-medium text-[#64748B] hover:bg-[#F8FAFC]">Kembali</a>
                        <x-ui.button type="submit">
                            <x-icon name="upload" class="h-4 w-4" />
                            Validasi & Impor Santri
                        </x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        </div>

        <div>
            <x-ui.card title="Panduan Kolom & Kode Unit" subtitle="Gunakan tepat 18 kolom pada baris ke-1.">
                <div class="space-y-3 text-xs">
                    <div>
                        <div class="font-semibold text-[#111827]">Kode Unit Pendidikan Aktif</div>
                        <div class="mt-1 flex flex-wrap gap-1.5">
                            @foreach ($activeUnits as $unit)
                                <x-ui.badge variant="info">{{ $unit->code }} ({{ $unit->name }})</x-ui.badge>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <div class="font-semibold text-[#111827]">Urutan Kolom Baris Pertama</div>
                        <ol class="mt-1 list-decimal space-y-0.5 pl-4 font-mono text-[11px] text-[#475569]">
                            @foreach ($headers as $header)
                                <li>{{ $header }}</li>
                            @endforeach
                        </ol>
                    </div>
                </div>
            </x-ui.card>
        </div>
    </div>
</x-layouts.app>

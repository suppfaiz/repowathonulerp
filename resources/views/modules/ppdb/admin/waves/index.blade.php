<x-layouts.app title="Gelombang PPDB Online" :breadcrumbs="[['label' => 'PPDB Online'], ['label' => 'Gelombang PPDB']]">
    <div>
        <h1 class="text-xl font-bold text-[#111827]">Gelombang &amp; Jadwal Penerimaan Santri Baru</h1>
        <p class="text-sm text-[#64748B]">Atur periode pendaftaran publik PPDB Online, target tahun ajaran, dan kuota penerima.</p>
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

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        @can('ppdb.waves.manage')
            <div class="lg:col-span-1">
                <x-ui.card title="Tambah Gelombang PPDB">
                    <form method="POST" action="{{ route('ppdb.admin.waves.store') }}" class="space-y-3">
                        @csrf
                        <div>
                            <label class="mb-1 block text-xs font-medium text-[#111827]">Tahun Ajaran Target <span class="text-[#DC2626]">*</span></label>
                            <select name="academic_year_id" required class="w-full rounded-lg border border-[#E2E8F0] px-3 py-1.5 text-xs">
                                @foreach ($academicYears as $year)
                                    <option value="{{ $year->id }}">{{ $year->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-[#111827]">Kode <span class="text-[#DC2626]">*</span></label>
                                <input type="text" name="code" required maxlength="40" placeholder="PPDB-2026-G2" class="w-full rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-xs uppercase" />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-[#111827]">Kuota (Opsional)</label>
                                <input type="number" name="quota" min="1" placeholder="250" class="w-full rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-xs" />
                            </div>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-[#111827]">Nama Gelombang <span class="text-[#DC2626]">*</span></label>
                            <input type="text" name="name" required maxlength="140" placeholder="Gelombang 2 Reguler" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-1.5 text-xs" />
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-[#111827]">Tanggal Buka <span class="text-[#DC2626]">*</span></label>
                                <input type="date" name="start_date" required class="w-full rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-xs" />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-[#111827]">Tanggal Tutup <span class="text-[#DC2626]">*</span></label>
                                <input type="date" name="end_date" required class="w-full rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-xs" />
                            </div>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-[#111827]">Ringkasan Persyaratan</label>
                            <textarea name="requirements_summary" rows="2" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-1.5 text-xs"></textarea>
                        </div>
                        <x-ui.button type="submit" class="w-full justify-center">Simpan Gelombang</x-ui.button>
                    </form>
                </x-ui.card>
            </div>
        @endcan

        <div class="{{ auth()->user()->can('ppdb.waves.manage') ? 'lg:col-span-2' : 'lg:col-span-3' }} space-y-4">
            @forelse ($waves as $wave)
                <x-ui.card>
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-semibold text-pondok-900 bg-[#F8FAFC] border border-[#E2E8F0] rounded px-2 py-0.5">{{ $wave->code }}</span>
                                <h2 class="text-base font-bold text-[#111827]">{{ $wave->name }}</h2>
                                @if ($wave->is_active)
                                    <x-ui.badge tone="success">Aktif</x-ui.badge>
                                @else
                                    <x-ui.badge tone="neutral">Nonaktif</x-ui.badge>
                                @endif
                            </div>
                            <p class="mt-1 text-xs text-[#64748B]">
                                Tahun Ajaran: <strong>{{ $wave->academicYear?->name }}</strong> &bull;
                                Periode: <strong>{{ $wave->start_date?->format('d M Y') }} – {{ $wave->end_date?->format('d M Y') }}</strong> &bull;
                                Pendaftar: <strong>{{ $wave->applicants_count }}</strong>
                                @if ($wave->quota) / Kuota {{ $wave->quota }} @endif
                            </p>
                        </div>

                        @can('ppdb.waves.manage')
                            @if (! $wave->is_active)
                                <form method="POST" action="{{ route('ppdb.admin.waves.activate', $wave) }}">
                                    @csrf
                                    <x-ui.button type="submit" size="sm">Aktifkan Gelombang</x-ui.button>
                                </form>
                            @endif
                        @endcan
                    </div>
                </x-ui.card>
            @empty
                <x-ui.empty-state title="Belum Ada Gelombang PPDB" description="Buat gelombang penerimaan santri baru terlebih dahulu untuk membuka pendaftaran publik." />
            @endforelse
        </div>
    </div>
</x-layouts.app>

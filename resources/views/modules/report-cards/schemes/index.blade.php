<x-layouts.app title="Skema Penilaian &amp; Predikat" :breadcrumbs="[['label' => 'Rapor Online'], ['label' => 'Skema Penilaian']]">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#111827]">Skema Penilaian, Bobot &amp; Predikat</h1>
            <p class="text-sm text-[#64748B]">Konfigurasi komponen nilai (total wajib tepat 100% sebelum diaktifkan) dan skala predikat tanpa celah per unit pendidikan.</p>
        </div>

        <form method="GET" action="{{ route('report-cards.schemes.index') }}" class="flex flex-wrap items-center gap-2">
            <select name="education_unit_id" class="rounded-lg border border-[#E2E8F0] bg-white px-3 py-1.5 text-sm text-[#111827]">
                <option value="">Semua Unit Pendidikan</option>
                @foreach ($educationUnits as $unit)
                    <option value="{{ $unit->id }}" @selected($selectedUnitId === $unit->id)>{{ $unit->code }} — {{ $unit->name }}</option>
                @endforeach
            </select>
            <x-ui.button type="submit" variant="secondary" size="sm">Filter</x-ui.button>
        </form>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] p-4 text-sm text-[#991B1B]">
            <p class="font-semibold">Terdapat kesalahan validasi pada konfigurasi skema penilaian:</p>
            <ul class="mt-1 list-disc pl-5 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        @can('grading-schemes.manage')
            <div class="lg:col-span-1">
                <x-ui.card title="Buat Skema Baru" subtitle="Definisikan komponen nilai dan skala predikat 0–100.">
                    <form
                        method="POST"
                        action="{{ route('report-cards.schemes.store') }}"
                        class="space-y-4"
                        x-data="{
                            components: [
                                { code: 'TGS', name: 'Tugas &amp; Harian', weight_percent: 25 },
                                { code: 'PRK', name: 'Praktik / Hafalan', weight_percent: 20 },
                                { code: 'PTS', name: 'Penilaian Tengah Semester', weight_percent: 25 },
                                { code: 'PAS', name: 'Penilaian Akhir Semester', weight_percent: 30 },
                            ],
                            predicates: [
                                { letter: 'A', min_score: 90, max_score: 100, description: 'Sangat Baik' },
                                { letter: 'B', min_score: 80, max_score: 89.99, description: 'Baik' },
                                { letter: 'C', min_score: 70, max_score: 79.99, description: 'Cukup' },
                                { letter: 'D', min_score: 0, max_score: 69.99, description: 'Perlu Bimbingan' },
                            ],
                            get totalWeight() {
                                return this.components.reduce((acc, row) => acc + (parseInt(row.weight_percent, 10) || 0), 0);
                            }
                        }"
                    >
                        @csrf
                        <div>
                            <label class="mb-1 block text-xs font-medium text-[#111827]">Unit Pendidikan <span class="text-[#DC2626]">*</span></label>
                            <select name="education_unit_id" required class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm">
                                <option value="">Pilih Unit...</option>
                                @foreach ($educationUnits as $unit)
                                    <option value="{{ $unit->id }}">{{ $unit->code }} — {{ $unit->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-[#111827]">Kode Skema <span class="text-[#DC2626]">*</span></label>
                                <input type="text" name="code" required maxlength="40" placeholder="MTS-2026" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm uppercase" />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-[#111827]">Jalur (Opsional)</label>
                                <select name="track" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm">
                                    <option value="">Umum / Default Unit</option>
                                    @foreach ($tracks as $trackKey => $trackLabel)
                                        <option value="{{ $trackKey }}">{{ $trackLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-3 gap-3">
                            <div class="col-span-2">
                                <label class="mb-1 block text-xs font-medium text-[#111827]">Nama Skema <span class="text-[#DC2626]">*</span></label>
                                <input type="text" name="name" required maxlength="120" placeholder="Skema Penilaian Semester" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-[#111827]">KKM <span class="text-[#DC2626]">*</span></label>
                                <input type="number" name="passing_score" value="75" step="0.01" min="0" max="100" required class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
                            </div>
                        </div>

                        <div class="rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] p-3 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold text-pondok-900">Komponen Nilai</span>
                                <span
                                    class="rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                    :class="totalWeight === 100 ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800'"
                                    x-text="'Total Bobot: ' + totalWeight + '%'"
                                ></span>
                            </div>

                            <template x-for="(comp, idx) in components" :key="idx">
                                <div class="grid grid-cols-12 gap-1.5 items-center">
                                    <input type="text" :name="`components[${idx}][code]`" x-model="comp.code" required maxlength="30" placeholder="Kode" class="col-span-3 rounded border border-[#E2E8F0] bg-white px-2 py-1 text-xs uppercase" />
                                    <input type="text" :name="`components[${idx}][name]`" x-model="comp.name" required maxlength="80" placeholder="Nama komponen" class="col-span-5 rounded border border-[#E2E8F0] bg-white px-2 py-1 text-xs" />
                                    <input type="number" :name="`components[${idx}][weight_percent]`" x-model="comp.weight_percent" required min="1" max="100" class="col-span-3 rounded border border-[#E2E8F0] bg-white px-2 py-1 text-xs text-right" />
                                    <button type="button" x-show="components.length > 1" @click="components.splice(idx, 1)" class="col-span-1 text-[#DC2626] hover:text-red-800 text-xs font-bold">&times;</button>
                                </div>
                            </template>

                            <button type="button" @click="components.push({ code: '', name: '', weight_percent: 0 })" class="text-xs font-medium text-pondok-900 hover:underline">+ Tambah Komponen</button>
                        </div>

                        <div class="rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] p-3 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold text-pondok-900">Skala Predikat (0.00–100.00)</span>
                            </div>

                            <template x-for="(pred, pidx) in predicates" :key="pidx">
                                <div class="grid grid-cols-12 gap-1.5 items-center">
                                    <input type="text" :name="`predicates[${pidx}][letter]`" x-model="pred.letter" required maxlength="5" class="col-span-2 rounded border border-[#E2E8F0] bg-white px-2 py-1 text-xs text-center uppercase font-semibold" />
                                    <input type="number" :name="`predicates[${pidx}][min_score]`" x-model="pred.min_score" step="0.01" min="0" max="100" required class="col-span-3 rounded border border-[#E2E8F0] bg-white px-1.5 py-1 text-xs" />
                                    <input type="number" :name="`predicates[${pidx}][max_score]`" x-model="pred.max_score" step="0.01" min="0" max="100" required class="col-span-3 rounded border border-[#E2E8F0] bg-white px-1.5 py-1 text-xs" />
                                    <input type="text" :name="`predicates[${pidx}][description]`" x-model="pred.description" required maxlength="120" class="col-span-4 rounded border border-[#E2E8F0] bg-white px-2 py-1 text-xs" />
                                </div>
                            </template>
                        </div>

                        <x-ui.button type="submit" class="w-full justify-center">Simpan Skema (Draf)</x-ui.button>
                    </form>
                </x-ui.card>
            </div>
        @endcan

        <div class="{{ auth()->user()->can('grading-schemes.manage') ? 'lg:col-span-2' : 'lg:col-span-3' }} space-y-4">
            @forelse ($schemes as $scheme)
                @php
                    $weightSum = $scheme->totalWeightPercent();
                @endphp
                <x-ui.card>
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-semibold text-pondok-900 bg-[#F8FAFC] border border-[#E2E8F0] rounded px-2 py-0.5">{{ $scheme->code }}</span>
                                <h2 class="text-base font-bold text-[#111827]">{{ $scheme->name }}</h2>
                                @if ($scheme->is_active)
                                    <x-ui.badge tone="success">Aktif</x-ui.badge>
                                @else
                                    <x-ui.badge tone="neutral">Nonaktif / Draf</x-ui.badge>
                                @endif
                                @if ($scheme->track)
                                    <x-ui.badge tone="info">{{ ucfirst($scheme->track) }}</x-ui.badge>
                                @endif
                            </div>
                            <p class="mt-1 text-xs text-[#64748B]">
                                Unit: <strong>{{ $scheme->educationUnit?->name }}</strong> &bull;
                                KKM Default: <strong>{{ number_format((float) $scheme->passing_score, 2) }}</strong> &bull;
                                Total Bobot: <strong class="{{ $weightSum === 100 ? 'text-[#16A34A]' : 'text-[#DC2626]' }}">{{ $weightSum }}%</strong>
                            </p>
                        </div>

                        @can('grading-schemes.manage')
                            @if (! $scheme->is_active)
                                <form method="POST" action="{{ route('report-cards.schemes.activate', $scheme) }}">
                                    @csrf
                                    <x-ui.button type="submit" size="sm" variant="primary">Aktifkan Skema</x-ui.button>
                                </form>
                            @endif
                        @endcan
                    </div>

                    <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div class="rounded-lg border border-[#E2E8F0] p-3">
                            <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-[#64748B]">Komponen Bobot</p>
                            <ul class="space-y-1 text-xs">
                                @foreach ($scheme->components as $component)
                                    <li class="flex items-center justify-between border-b border-[#F1F5F9] pb-1 last:border-b-0 last:pb-0">
                                        <span><span class="font-mono text-[#64748B]">{{ $component->code }}</span> — {{ $component->name }}</span>
                                        <span class="font-semibold text-pondok-900">{{ $component->weight_percent }}%</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="rounded-lg border border-[#E2E8F0] p-3">
                            <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-[#64748B]">Skala Predikat</p>
                            <ul class="space-y-1 text-xs">
                                @foreach ($scheme->predicates as $predicate)
                                    <li class="flex items-center justify-between border-b border-[#F1F5F9] pb-1 last:border-b-0 last:pb-0">
                                        <span><strong class="text-pondok-900">{{ $predicate->letter }}</strong> ({{ $predicate->description }})</span>
                                        <span class="font-mono text-[#64748B]">{{ number_format((float) $predicate->min_score, 2) }}–{{ number_format((float) $predicate->max_score, 2) }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </x-ui.card>
            @empty
                <x-ui.empty-state title="Belum Ada Skema Penilaian" description="Tambahkan skema komponen penilaian dan predikat untuk unit pendidikan terlebih dahulu." />
            @endforelse

            <div>
                {{ $schemes->links() }}
            </div>
        </div>
    </div>
</x-layouts.app>

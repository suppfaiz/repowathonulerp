<x-layouts.app title="Kurikulum & Mata Pelajaran" :breadcrumbs="[['label' => 'Akademik'], ['label' => 'Kurikulum & Mapel']]">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#111827]">Kurikulum &amp; Mata Pelajaran</h1>
            <p class="text-sm text-[#64748B]">Kelola struktur kurikulum dan katalog mata pelajaran terpisah untuk satuan formal, diniyah, dan tahfidz.</p>
        </div>
        <form method="GET" action="{{ route('academic.curricula.index') }}" class="flex flex-wrap items-center gap-2">
            <select name="track" class="rounded-lg border border-[#E2E8F0] bg-white px-3 py-1.5 text-sm text-[#111827]">
                <option value="">Semua Jalur</option>
                @foreach ($tracks as $key => $label)
                    <option value="{{ $key }}" @selected($selectedTrack === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="education_unit_id" class="rounded-lg border border-[#E2E8F0] bg-white px-3 py-1.5 text-sm text-[#111827]">
                <option value="">Semua Unit</option>
                @foreach ($educationUnits as $unit)
                    <option value="{{ $unit->id }}" @selected($selectedUnitId === $unit->id)>{{ $unit->code }} — {{ $unit->name }}</option>
                @endforeach
            </select>
            <x-ui.button type="submit" variant="secondary" size="sm">Filter</x-ui.button>
        </form>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] p-4 text-sm text-[#991B1B]">
            <p class="font-semibold">Terdapat kesalahan pada data kurikulum/mata pelajaran:</p>
            <ul class="mt-1 list-disc pl-5 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        @if (auth()->user()->can('curricula.manage') || auth()->user()->can('subjects.manage'))
            <div class="space-y-6">
                @can('curricula.manage')
                    <x-ui.card title="Tambah Kurikulum" subtitle="Hubungkan kurikulum dengan unit pendidikan terkait.">
                        <form method="POST" action="{{ route('academic.curricula.store') }}" class="space-y-3">
                            @csrf
                            <div>
                                <label class="mb-1 block text-xs font-medium text-[#111827]">Unit Pendidikan <span class="text-[#DC2626]">*</span></label>
                                <select name="education_unit_id" required class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm">
                                    <option value="">Pilih unit...</option>
                                    @foreach ($educationUnits as $unit)
                                        <option value="{{ $unit->id }}">{{ $unit->code }} — {{ $unit->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-[#111827]">Kode <span class="text-[#DC2626]">*</span></label>
                                    <input name="code" type="text" required maxlength="40" placeholder="KUR-MTS-2026" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-[#111827]">Tahun Berlaku <span class="text-[#DC2626]">*</span></label>
                                    <input name="effective_year" type="number" required min="2000" max="2100" value="{{ date('Y') }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
                                </div>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-[#111827]">Nama Kurikulum <span class="text-[#DC2626]">*</span></label>
                                <input name="name" type="text" required maxlength="120" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-[#111827]">Jalur <span class="text-[#DC2626]">*</span></label>
                                <select name="track" required class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm">
                                    @foreach ($tracks as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <label class="inline-flex items-center gap-2 text-xs text-[#111827]">
                                <input type="checkbox" name="is_active" value="1" checked class="rounded border-[#E2E8F0] text-pondok-900" />
                                Kurikulum aktif digunakan
                            </label>
                            <x-ui.button type="submit" variant="primary" class="w-full justify-center">Simpan Kurikulum</x-ui.button>
                        </form>
                    </x-ui.card>
                @endcan

                @can('subjects.manage')
                    <x-ui.card title="Tambah Mata Pelajaran" subtitle="Tambahkan mapel ke salah satu kurikulum aktif.">
                        <form method="POST" action="{{ route('academic.subjects.store') }}" class="space-y-3">
                            @csrf
                            <div>
                                <label class="mb-1 block text-xs font-medium text-[#111827]">Kurikulum <span class="text-[#DC2626]">*</span></label>
                                <select name="curriculum_id" required class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm">
                                    <option value="">Pilih kurikulum...</option>
                                    @foreach ($curricula as $currOption)
                                        <option value="{{ $currOption->id }}">
                                            {{ $currOption->code }} ({{ $currOption->educationUnit?->code }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-[#111827]">Kode Mapel <span class="text-[#DC2626]">*</span></label>
                                    <input name="code" type="text" required maxlength="40" placeholder="FQH-7" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-[#111827]">JP / Pekan <span class="text-[#DC2626]">*</span></label>
                                    <input name="weekly_hours" type="number" required min="1" max="30" value="2" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
                                </div>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-[#111827]">Nama Mata Pelajaran <span class="text-[#DC2626]">*</span></label>
                                <input name="name" type="text" required maxlength="120" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-[#111827]">Kategori <span class="text-[#DC2626]">*</span></label>
                                    <select name="category" required class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm">
                                        @foreach ($subjectCategories as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-[#111827]">Tingkat</label>
                                    <input name="grade_level" type="text" maxlength="20" placeholder="7 / Ula 1" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
                                </div>
                            </div>
                            <x-ui.button type="submit" variant="primary" class="w-full justify-center">Simpan Mata Pelajaran</x-ui.button>
                        </form>
                    </x-ui.card>
                @endcan
            </div>
        @endif

        <div class="{{ (auth()->user()->can('curricula.manage') || auth()->user()->can('subjects.manage')) ? 'lg:col-span-2' : 'lg:col-span-3' }} space-y-4">
            @if ($curricula->isEmpty())
                <x-ui.card>
                    <x-ui.empty-state icon="book-open" title="Belum ada kurikulum" description="Tambahkan kurikulum formal, diniyah, atau tahfidz terlebih dahulu." />
                </x-ui.card>
            @else
                @foreach ($curricula as $curriculum)
                    <x-ui.card>
                        <div class="space-y-4">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded bg-pondok-100 px-2 py-0.5 font-mono text-xs font-semibold text-pondok-900">{{ $curriculum->code }}</span>
                                        <h2 class="text-base font-bold text-[#111827]">{{ $curriculum->name }}</h2>
                                        <x-ui.badge variant="info">{{ $tracks[$curriculum->track] ?? $curriculum->track }}</x-ui.badge>
                                        <x-ui.badge :variant="$curriculum->is_active ? 'success' : 'warning'">
                                            {{ $curriculum->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </x-ui.badge>
                                    </div>
                                    <p class="mt-1 text-xs text-[#64748B]">
                                        Unit: {{ $curriculum->educationUnit?->name }} ({{ $curriculum->educationUnit?->code }})
                                        &bull; Berlaku {{ $curriculum->effective_year }}
                                        &bull; {{ $curriculum->subjects->count() }} mata pelajaran
                                    </p>
                                </div>
                            </div>

                            @if ($curriculum->subjects->isEmpty())
                                <p class="text-xs italic text-[#64748B]">Belum ada mata pelajaran pada kurikulum ini.</p>
                            @else
                                <div class="overflow-x-auto">
                                    <table class="min-w-full divide-y divide-[#E2E8F0] text-sm">
                                        <thead>
                                            <tr class="text-left text-xs font-semibold uppercase tracking-wide text-[#64748B]">
                                                <th class="py-2 pr-3">Kode</th>
                                                <th class="py-2 pr-3">Mata Pelajaran</th>
                                                <th class="py-2 pr-3">Kategori</th>
                                                <th class="py-2 pr-3">Tingkat</th>
                                                <th class="py-2 pr-3">JP/Pekan</th>
                                                <th class="py-2 pr-3">Status</th>
                                                @can('subjects.manage')
                                                    <th class="py-2 text-right">Aksi</th>
                                                @endcan
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-[#E2E8F0]">
                                            @foreach ($curriculum->subjects as $subject)
                                                <tr x-data="{ editingSubj: false }">
                                                    <td class="py-2 pr-3 font-mono text-xs font-semibold text-pondok-900">{{ $subject->code }}</td>
                                                    <td class="py-2 pr-3 font-medium text-[#111827]">
                                                        {{ $subject->name }}
                                                        @can('subjects.manage')
                                                            <form x-show="editingSubj" x-cloak method="POST" action="{{ route('academic.subjects.update', $subject) }}" class="mt-2 grid grid-cols-2 gap-2 rounded border border-[#E2E8F0] bg-[#F8FAFC] p-2">
                                                                @csrf
                                                                @method('PUT')
                                                                <input type="hidden" name="expected_updated_at" value="{{ $subject->updated_at?->toIso8601String() }}" />
                                                                <input name="code" type="text" required value="{{ $subject->code }}" class="rounded border border-[#E2E8F0] bg-white px-2 py-1 text-xs" />
                                                                <input name="name" type="text" required value="{{ $subject->name }}" class="rounded border border-[#E2E8F0] bg-white px-2 py-1 text-xs" />
                                                                <select name="category" class="rounded border border-[#E2E8F0] bg-white px-2 py-1 text-xs">
                                                                    @foreach ($subjectCategories as $key => $label)
                                                                        <option value="{{ $key }}" @selected($subject->category === $key)>{{ $label }}</option>
                                                                    @endforeach
                                                                </select>
                                                                <div class="grid grid-cols-2 gap-1">
                                                                    <input name="grade_level" type="text" value="{{ $subject->grade_level }}" class="rounded border border-[#E2E8F0] bg-white px-2 py-1 text-xs" />
                                                                    <input name="weekly_hours" type="number" min="1" max="30" required value="{{ $subject->weekly_hours }}" class="rounded border border-[#E2E8F0] bg-white px-2 py-1 text-xs" />
                                                                </div>
                                                                <div class="col-span-2 flex justify-end gap-2">
                                                                    <x-ui.button type="button" variant="secondary" size="sm" @click="editingSubj = false">Batal</x-ui.button>
                                                                    <x-ui.button type="submit" variant="primary" size="sm">Simpan</x-ui.button>
                                                                </div>
                                                            </form>
                                                        @endcan
                                                    </td>
                                                    <td class="py-2 pr-3 text-xs text-[#475569]">{{ $subjectCategories[$subject->category] ?? $subject->category }}</td>
                                                    <td class="py-2 pr-3 text-xs text-[#475569]">{{ $subject->grade_level ?? 'Umum' }}</td>
                                                    <td class="py-2 pr-3 text-xs text-[#111827]">{{ $subject->weekly_hours }} JP</td>
                                                    <td class="py-2 pr-3">
                                                        <x-ui.badge :variant="$subject->is_active ? 'success' : 'warning'">
                                                            {{ $subject->is_active ? 'Aktif' : 'Nonaktif' }}
                                                        </x-ui.badge>
                                                    </td>
                                                    @can('subjects.manage')
                                                        <td class="py-2 text-right">
                                                            <div class="inline-flex items-center gap-1.5">
                                                                <x-ui.button type="button" variant="secondary" size="sm" @click="editingSubj = !editingSubj">Ubah</x-ui.button>
                                                                <form method="POST" action="{{ route('academic.subjects.toggle', $subject) }}">
                                                                    @csrf
                                                                    <x-ui.button type="submit" variant="secondary" size="sm">
                                                                        {{ $subject->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                                    </x-ui.button>
                                                                </form>
                                                            </div>
                                                        </td>
                                                    @endcan
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                    </x-ui.card>
                @endforeach
            @endif
        </div>
    </div>
</x-layouts.app>

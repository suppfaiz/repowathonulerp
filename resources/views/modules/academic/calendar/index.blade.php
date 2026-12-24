<x-layouts.app title="Kalender Akademik" :breadcrumbs="[['label' => 'Akademik'], ['label' => 'Kalender Akademik']]">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#111827]">Kalender Akademik Pondok</h1>
            <p class="text-sm text-[#64748B]">Atur tahun ajaran dan semester berjalan. Sistem menjamin hanya satu tahun ajaran dan satu semester aktif pada satu waktu.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if ($activeYear)
                <x-ui.badge variant="success">Tahun Aktif: {{ $activeYear->name }}</x-ui.badge>
            @else
                <x-ui.badge variant="warning">Belum Ada Tahun Ajaran Aktif</x-ui.badge>
            @endif
            @if ($activeSemester)
                <x-ui.badge variant="info">Semester Aktif: {{ $activeSemester->name }}</x-ui.badge>
            @else
                <x-ui.badge variant="warning">Belum Ada Semester Aktif</x-ui.badge>
            @endif
        </div>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] p-4 text-sm text-[#991B1B]">
            <p class="font-semibold">Terdapat kesalahan pada data kalender:</p>
            <ul class="mt-1 list-disc pl-5 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        @can('academic-years.manage')
            <div class="space-y-6">
                <x-ui.card title="Tambah Tahun Ajaran" subtitle="Tahun ajaran baru berstatus rancangan sampai diaktifkan.">
                    <form method="POST" action="{{ route('academic.years.store') }}" class="space-y-3">
                        @csrf
                        <div>
                            <label for="ay-code" class="mb-1 block text-xs font-medium text-[#111827]">Kode <span class="text-[#DC2626]">*</span></label>
                            <input id="ay-code" name="code" type="text" required maxlength="30" value="{{ old('code') }}" placeholder="2027-2028" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none" />
                        </div>
                        <div>
                            <label for="ay-name" class="mb-1 block text-xs font-medium text-[#111827]">Nama Tahun Ajaran <span class="text-[#DC2626]">*</span></label>
                            <input id="ay-name" name="name" type="text" required maxlength="100" value="{{ old('name') }}" placeholder="Tahun Ajaran 2027/2028" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none" />
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="ay-start" class="mb-1 block text-xs font-medium text-[#111827]">Tanggal Mulai <span class="text-[#DC2626]">*</span></label>
                                <input id="ay-start" name="start_date" type="date" required value="{{ old('start_date') }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none" />
                            </div>
                            <div>
                                <label for="ay-end" class="mb-1 block text-xs font-medium text-[#111827]">Tanggal Selesai <span class="text-[#DC2626]">*</span></label>
                                <input id="ay-end" name="end_date" type="date" required value="{{ old('end_date') }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none" />
                            </div>
                        </div>
                        <div>
                            <label for="ay-notes" class="mb-1 block text-xs font-medium text-[#111827]">Catatan</label>
                            <textarea id="ay-notes" name="notes" rows="2" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none">{{ old('notes') }}</textarea>
                        </div>
                        <x-ui.button type="submit" variant="primary" class="w-full justify-center">
                            <x-icon name="plus" class="h-4 w-4" />
                            Simpan Tahun Ajaran
                        </x-ui.button>
                    </form>
                </x-ui.card>

                <x-ui.card title="Tambah Semester" subtitle="Rentang tanggal semester wajib berada dalam rentang tahun ajaran induk.">
                    <form method="POST" action="{{ route('academic.semesters.store') }}" class="space-y-3">
                        @csrf
                        <div>
                            <label for="sem-year" class="mb-1 block text-xs font-medium text-[#111827]">Tahun Ajaran <span class="text-[#DC2626]">*</span></label>
                            <select id="sem-year" name="academic_year_id" required class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none">
                                <option value="">Pilih tahun ajaran...</option>
                                @foreach ($academicYears as $yearOption)
                                    <option value="{{ $yearOption->id }}" @selected((int) old('academic_year_id') === $yearOption->id)>
                                        {{ $yearOption->name }} ({{ $yearOption->code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="sem-code" class="mb-1 block text-xs font-medium text-[#111827]">Kode Semester <span class="text-[#DC2626]">*</span></label>
                                <input id="sem-code" name="code" type="text" required maxlength="30" value="{{ old('code') }}" placeholder="2027-2028-GANJIL" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none" />
                            </div>
                            <div>
                                <label for="sem-order" class="mb-1 block text-xs font-medium text-[#111827]">Urutan <span class="text-[#DC2626]">*</span></label>
                                <select id="sem-order" name="term_order" required class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none">
                                    <option value="1" @selected((int) old('term_order', 1) === 1)>1 — Ganjil</option>
                                    <option value="2" @selected((int) old('term_order') === 2)>2 — Genap</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label for="sem-name" class="mb-1 block text-xs font-medium text-[#111827]">Nama Semester <span class="text-[#DC2626]">*</span></label>
                            <input id="sem-name" name="name" type="text" required maxlength="100" value="{{ old('name') }}" placeholder="Semester Ganjil 2027/2028" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none" />
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="sem-start" class="mb-1 block text-xs font-medium text-[#111827]">Tanggal Mulai <span class="text-[#DC2626]">*</span></label>
                                <input id="sem-start" name="start_date" type="date" required value="{{ old('start_date') }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none" />
                            </div>
                            <div>
                                <label for="sem-end" class="mb-1 block text-xs font-medium text-[#111827]">Tanggal Selesai <span class="text-[#DC2626]">*</span></label>
                                <input id="sem-end" name="end_date" type="date" required value="{{ old('end_date') }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none" />
                            </div>
                        </div>
                        <x-ui.button type="submit" variant="primary" class="w-full justify-center">
                            <x-icon name="plus" class="h-4 w-4" />
                            Simpan Semester
                        </x-ui.button>
                    </form>
                </x-ui.card>
            </div>
        @endcan

        <div class="@can('academic-years.manage') lg:col-span-2 @else lg:col-span-3 @endcan space-y-4">
            @if ($academicYears->isEmpty())
                <x-ui.card>
                    <x-ui.empty-state icon="calendar" title="Belum ada tahun ajaran" description="Tambahkan tahun ajaran pertama untuk mulai menyusun semester dan kelas." />
                </x-ui.card>
            @else
                @foreach ($academicYears as $year)
                    <x-ui.card>
                        <div x-data="{ editingYear: false }" class="space-y-4">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded bg-pondok-100 px-2 py-0.5 font-mono text-xs font-semibold text-pondok-900">{{ $year->code }}</span>
                                        <h2 class="text-base font-bold text-[#111827]">{{ $year->name }}</h2>
                                        <x-ui.badge :variant="$year->is_active ? 'success' : ($year->status === 'selesai' ? 'neutral' : 'warning')">
                                            {{ $year->is_active ? 'Aktif' : (\App\Modules\ManajemenAkademik\Models\AcademicYear::STATUSES[$year->status] ?? $year->status) }}
                                        </x-ui.badge>
                                    </div>
                                    <p class="mt-1 text-xs text-[#64748B]">
                                        Periode: {{ $year->start_date?->format('d M Y') }} s/d {{ $year->end_date?->format('d M Y') }}
                                        &bull; {{ $year->classrooms_count }} kelas &bull; {{ $year->enrollments_count }} penempatan santri
                                    </p>
                                    @if ($year->notes)
                                        <p class="mt-1 text-xs text-[#475569]">{{ $year->notes }}</p>
                                    @endif
                                </div>

                                @can('academic-years.manage')
                                    <div class="flex flex-wrap items-center gap-2">
                                        @if (! $year->is_active)
                                            <form method="POST" action="{{ route('academic.years.activate', $year) }}">
                                                @csrf
                                                <x-ui.button type="submit" variant="primary" size="sm">Aktifkan Tahun</x-ui.button>
                                            </form>
                                        @endif
                                        <x-ui.button type="button" variant="secondary" size="sm" @click="editingYear = !editingYear">Ubah</x-ui.button>
                                        @if (! $year->is_active && $year->semesters->isEmpty() && $year->classrooms_count === 0 && $year->enrollments_count === 0)
                                            <form method="POST" action="{{ route('academic.years.destroy', $year) }}" onsubmit="return confirm('Hapus tahun ajaran rancangan ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <x-ui.button type="submit" variant="danger" size="sm">Hapus</x-ui.button>
                                            </form>
                                        @endif
                                    </div>
                                @endcan
                            </div>

                            @can('academic-years.manage')
                                <form x-show="editingYear" x-cloak method="POST" action="{{ route('academic.years.update', $year) }}" class="grid grid-cols-1 gap-3 rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] p-3 sm:grid-cols-2">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="expected_updated_at" value="{{ $year->updated_at?->toIso8601String() }}" />
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-[#111827]">Kode</label>
                                        <input name="code" type="text" required value="{{ $year->code }}" class="w-full rounded-lg border border-[#E2E8F0] bg-white px-2.5 py-1.5 text-sm" />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-[#111827]">Nama Tahun Ajaran</label>
                                        <input name="name" type="text" required value="{{ $year->name }}" class="w-full rounded-lg border border-[#E2E8F0] bg-white px-2.5 py-1.5 text-sm" />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-[#111827]">Tanggal Mulai</label>
                                        <input name="start_date" type="date" required value="{{ $year->start_date?->format('Y-m-d') }}" class="w-full rounded-lg border border-[#E2E8F0] bg-white px-2.5 py-1.5 text-sm" />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-[#111827]">Tanggal Selesai</label>
                                        <input name="end_date" type="date" required value="{{ $year->end_date?->format('Y-m-d') }}" class="w-full rounded-lg border border-[#E2E8F0] bg-white px-2.5 py-1.5 text-sm" />
                                    </div>
                                    <div class="sm:col-span-2 flex items-center justify-end gap-2">
                                        <x-ui.button type="button" variant="secondary" size="sm" @click="editingYear = false">Batal</x-ui.button>
                                        <x-ui.button type="submit" variant="primary" size="sm">Simpan Perubahan</x-ui.button>
                                    </div>
                                </form>
                            @endcan

                            <div class="border-t border-[#E2E8F0] pt-3">
                                <h3 class="mb-2 text-xs font-semibold uppercase tracking-wide text-[#64748B]">Daftar Semester</h3>
                                @if ($year->semesters->isEmpty())
                                    <p class="text-xs italic text-[#64748B]">Belum ada semester pada tahun ajaran ini.</p>
                                @else
                                    <div class="space-y-2">
                                        @foreach ($year->semesters as $semester)
                                            <div x-data="{ editingSem: false }" class="rounded-lg border border-[#E2E8F0] bg-white p-3">
                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                    <div>
                                                        <div class="flex items-center gap-2">
                                                            <span class="font-mono text-xs font-semibold text-pondok-900">{{ $semester->code }}</span>
                                                            <span class="text-sm font-semibold text-[#111827]">{{ $semester->name }}</span>
                                                            <x-ui.badge variant="neutral">Semester {{ $semester->term_order }}</x-ui.badge>
                                                            <x-ui.badge :variant="$semester->is_active ? 'success' : ($semester->status === 'selesai' ? 'neutral' : 'warning')">
                                                                {{ $semester->is_active ? 'Aktif' : (\App\Modules\ManajemenAkademik\Models\Semester::STATUSES[$semester->status] ?? $semester->status) }}
                                                            </x-ui.badge>
                                                        </div>
                                                        <p class="mt-0.5 text-xs text-[#64748B]">
                                                            {{ $semester->start_date?->format('d M Y') }} s/d {{ $semester->end_date?->format('d M Y') }}
                                                        </p>
                                                    </div>
                                                    @can('academic-years.manage')
                                                        <div class="flex flex-wrap items-center gap-2">
                                                            @if (! $semester->is_active)
                                                                <form method="POST" action="{{ route('academic.semesters.activate', $semester) }}">
                                                                    @csrf
                                                                    <x-ui.button type="submit" variant="primary" size="sm">Aktifkan</x-ui.button>
                                                                </form>
                                                            @endif
                                                            <x-ui.button type="button" variant="secondary" size="sm" @click="editingSem = !editingSem">Ubah</x-ui.button>
                                                            @if (! $semester->is_active)
                                                                <form method="POST" action="{{ route('academic.semesters.destroy', $semester) }}" onsubmit="return confirm('Hapus semester ini?')">
                                                                    @csrf
                                                                    @method('DELETE')
                                                                    <x-ui.button type="submit" variant="danger" size="sm">Hapus</x-ui.button>
                                                                </form>
                                                            @endif
                                                        </div>
                                                    @endcan
                                                </div>

                                                @can('academic-years.manage')
                                                    <form x-show="editingSem" x-cloak method="POST" action="{{ route('academic.semesters.update', $semester) }}" class="mt-3 grid grid-cols-1 gap-2 rounded border border-[#E2E8F0] bg-[#F8FAFC] p-2.5 sm:grid-cols-2">
                                                        @csrf
                                                        @method('PUT')
                                                        <input type="hidden" name="expected_updated_at" value="{{ $semester->updated_at?->toIso8601String() }}" />
                                                        <input name="code" type="text" required value="{{ $semester->code }}" class="rounded border border-[#E2E8F0] bg-white px-2 py-1 text-xs" />
                                                        <input name="name" type="text" required value="{{ $semester->name }}" class="rounded border border-[#E2E8F0] bg-white px-2 py-1 text-xs" />
                                                        <select name="term_order" class="rounded border border-[#E2E8F0] bg-white px-2 py-1 text-xs">
                                                            <option value="1" @selected($semester->term_order === 1)>1 — Ganjil</option>
                                                            <option value="2" @selected($semester->term_order === 2)>2 — Genap</option>
                                                        </select>
                                                        <div class="grid grid-cols-2 gap-2">
                                                            <input name="start_date" type="date" required value="{{ $semester->start_date?->format('Y-m-d') }}" class="rounded border border-[#E2E8F0] bg-white px-2 py-1 text-xs" />
                                                            <input name="end_date" type="date" required value="{{ $semester->end_date?->format('Y-m-d') }}" class="rounded border border-[#E2E8F0] bg-white px-2 py-1 text-xs" />
                                                        </div>
                                                        <div class="sm:col-span-2 flex justify-end gap-2">
                                                            <x-ui.button type="button" variant="secondary" size="sm" @click="editingSem = false">Batal</x-ui.button>
                                                            <x-ui.button type="submit" variant="primary" size="sm">Simpan</x-ui.button>
                                                        </div>
                                                    </form>
                                                @endcan
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    </x-ui.card>
                @endforeach
            @endif
        </div>
    </div>
</x-layouts.app>

<div class="space-y-4">
    <x-ui.card>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <div class="lg:col-span-2">
                <label class="mb-1 block text-xs font-medium text-[#64748B]">Cari Kelas / Kode / Ruang</label>
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Contoh: 7A, Tahfidz, Ruang Abu Bakar..."
                    class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none"
                />
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-[#64748B]">Tahun Ajaran</label>
                <select wire:model.live="academicYearId" class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm text-[#111827]">
                    <option value="">Semua Tahun</option>
                    @foreach ($academicYears as $year)
                        <option value="{{ $year->id }}">{{ $year->name }} @if($year->is_active) (Aktif) @endif</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-[#64748B]">Unit Pendidikan</label>
                <select wire:model.live="educationUnitId" class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm text-[#111827]">
                    <option value="">Semua Unit</option>
                    @foreach ($educationUnits as $unit)
                        <option value="{{ $unit->id }}">{{ $unit->code }} — {{ $unit->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end gap-2">
                <div class="flex-1">
                    <label class="mb-1 block text-xs font-medium text-[#64748B]">Jenis Rombel</label>
                    <select wire:model.live="genderPolicy" class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm text-[#111827]">
                        <option value="">Semua</option>
                        @foreach ($genderPolicies as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <x-ui.button type="button" variant="secondary" wire:click="clearFilters">Reset</x-ui.button>
            </div>
        </div>
    </x-ui.card>

    @if ($classrooms->isEmpty())
        <x-ui.card>
            <x-ui.empty-state icon="layers" title="Belum ada kelas ditemukan" description="Buat rombongan belajar baru atau sesuaikan filter pencarian di atas." />
        </x-ui.card>
    @else
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($classrooms as $classroom)
                <x-ui.card>
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="rounded bg-pondok-100 px-2 py-0.5 font-mono text-xs font-semibold text-pondok-900">{{ $classroom->code }}</span>
                                <x-ui.badge variant="info">{{ $classroom->educationUnit?->code }}</x-ui.badge>
                                <x-ui.badge variant="neutral">{{ $genderPolicies[$classroom->gender_policy] ?? $classroom->gender_policy }}</x-ui.badge>
                            </div>
                            <h2 class="mt-2 text-base font-bold text-[#111827]">
                                <a href="{{ route('academic.classrooms.show', $classroom) }}" class="hover:text-pondok-900 hover:underline">
                                    {{ $classroom->name }}
                                </a>
                            </h2>
                            <p class="text-xs text-[#64748B]">
                                Tingkat {{ $classroom->grade_level }} &bull; {{ $classroom->academicYear?->name }}
                                @if ($classroom->room_name)
                                    &bull; {{ $classroom->room_name }}
                                @endif
                            </p>
                        </div>
                        <x-ui.badge :variant="$classroom->is_active ? 'success' : 'warning'">
                            {{ $classroom->is_active ? 'Aktif' : 'Nonaktif' }}
                        </x-ui.badge>
                    </div>

                    <div class="mt-4 space-y-2 border-t border-[#E2E8F0] pt-3 text-xs">
                        <div class="flex items-center justify-between text-[#475569]">
                            <span>Wali Kelas</span>
                            <span class="font-medium text-[#111827]">{{ $classroom->homeroomTeacher?->staffMember?->full_name ?? 'Belum ditetapkan' }}</span>
                        </div>
                        <div class="flex items-center justify-between text-[#475569]">
                            <span>Okupansi Santri</span>
                            <span class="font-semibold text-pondok-900">{{ $classroom->active_enrollments_count }} / {{ $classroom->capacity }} santri</span>
                        </div>
                    </div>

                    <div class="mt-4 flex items-center justify-end gap-2">
                        <x-ui.button href="{{ route('academic.classrooms.show', $classroom) }}" variant="primary" size="sm">Detail &amp; Rombel</x-ui.button>
                        @can('classrooms.manage')
                            <x-ui.button href="{{ route('academic.classrooms.edit', $classroom) }}" variant="secondary" size="sm">Ubah</x-ui.button>
                        @endcan
                    </div>
                </x-ui.card>
            @endforeach
        </div>

        <div class="mt-4">
            {{ $classrooms->links() }}
        </div>
    @endif
</div>

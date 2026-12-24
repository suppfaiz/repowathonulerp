<div class="space-y-6">
    <x-ui.card>
        <div class="grid grid-cols-1 gap-3 md:grid-cols-4">
            <div>
                <label class="mb-1 block text-xs font-medium text-[#64748B]">Semester</label>
                <select wire:model.live="semesterId" class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm">
                    @foreach ($semesters as $semester)
                        <option value="{{ $semester->id }}">{{ $semester->name }} @if($semester->is_active) (Aktif) @endif</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-[#64748B]">Filter Kelas</label>
                <select wire:model.live="classroomId" class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm">
                    <option value="">Semua Kelas</option>
                    @foreach ($classrooms as $classroom)
                        <option value="{{ $classroom->id }}">{{ $classroom->educationUnit?->code }} — {{ $classroom->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-[#64748B]">Filter Guru</label>
                <select wire:model.live="teacherId" class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm">
                    <option value="">Semua Guru</option>
                    @foreach ($teachers as $teacher)
                        <option value="{{ $teacher->id }}">{{ $teacher->staffMember?->full_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end justify-end">
                @can('schedules.export')
                    <x-ui.button
                        href="{{ route('academic.schedules.pdf', array_filter(['semester_id' => $activeSemesterId ?: null, 'classroom_id' => $classroomId !== '' ? $classroomId : null, 'teacher_id' => $teacherId !== '' ? $teacherId : null])) }}"
                        variant="secondary"
                        class="w-full justify-center"
                    >
                        <x-icon name="printer" class="h-4 w-4" />
                        Unduh PDF Jadwal
                    </x-ui.button>
                @endcan
            </div>
        </div>
    </x-ui.card>

    @can('schedules.manage')
        <x-ui.card title="Tambah Slot Jadwal" subtitle="Pilih penugasan guru-mapel-kelas lalu tentukan hari dan rentang jam pelajaran.">
            @if ($assignments->isEmpty())
                <p class="text-xs text-[#64748B]">Belum ada penugasan guru mengajar aktif pada semester/filter ini. Tambahkan penugasan melalui halaman detail kelas.</p>
            @else
                <form method="POST" action="{{ route('academic.schedules.store') }}" class="grid grid-cols-1 gap-3 md:grid-cols-6">
                    @csrf
                    <div class="md:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-[#111827]">Kelas — Mapel — Guru <span class="text-[#DC2626]">*</span></label>
                        <select name="teaching_assignment_id" required class="w-full rounded-lg border border-[#E2E8F0] bg-white px-2.5 py-2 text-sm">
                            <option value="">Pilih penugasan...</option>
                            @foreach ($assignments as $ta)
                                <option value="{{ $ta->id }}" @selected((int) old('teaching_assignment_id') === $ta->id)>
                                    {{ $ta->classroom?->name }} — {{ $ta->subject?->name }} ({{ $ta->teacher?->staffMember?->full_name }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-[#111827]">Hari <span class="text-[#DC2626]">*</span></label>
                        <select name="day_of_week" required class="w-full rounded-lg border border-[#E2E8F0] bg-white px-2.5 py-2 text-sm">
                            @foreach ($days as $dayNum => $dayName)
                                <option value="{{ $dayNum }}" @selected((int) old('day_of_week', 1) === $dayNum)>{{ $dayName }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-[#111827]">Jam Mulai <span class="text-[#DC2626]">*</span></label>
                        <input name="start_time" type="time" required value="{{ old('start_time', '07:00') }}" class="w-full rounded-lg border border-[#E2E8F0] px-2.5 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-[#111827]">Jam Selesai <span class="text-[#DC2626]">*</span></label>
                        <input name="end_time" type="time" required value="{{ old('end_time', '08:30') }}" class="w-full rounded-lg border border-[#E2E8F0] px-2.5 py-2 text-sm" />
                    </div>
                    <div class="flex items-end gap-2">
                        <div class="flex-1">
                            <label class="mb-1 block text-xs font-medium text-[#111827]">Ruang</label>
                            <input name="room_label" type="text" maxlength="60" value="{{ old('room_label') }}" placeholder="R.01" class="w-full rounded-lg border border-[#E2E8F0] px-2.5 py-2 text-sm" />
                        </div>
                        <x-ui.button type="submit" variant="primary">Simpan</x-ui.button>
                    </div>
                </form>
            @endif
        </x-ui.card>
    @endcan

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($days as $dayNum => $dayName)
            @php
                $daySlots = $slotsByDay->get($dayNum, collect());
            @endphp
            <x-ui.card :title="$dayName" :subtitle="$daySlots->count() . ' sesi pelajaran'">
                @if ($daySlots->isEmpty())
                    <p class="text-xs italic text-[#94A3B8]">Belum ada jadwal pada hari {{ $dayName }}.</p>
                @else
                    <div class="space-y-2.5">
                        @foreach ($daySlots as $slot)
                            <div x-data="{ editingSlot: false }" class="rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] p-3 text-xs">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <div class="flex items-center gap-1.5">
                                            <span class="rounded bg-pondok-900 px-1.5 py-0.5 font-mono text-[11px] font-semibold text-white">
                                                {{ $slot->start_time }}–{{ $slot->end_time }}
                                            </span>
                                            <span class="font-semibold text-[#111827]">{{ $slot->subject?->name }}</span>
                                        </div>
                                        <p class="mt-1 text-[#475569]">
                                            {{ $slot->classroom?->name }} &bull; {{ $slot->teacher?->staffMember?->full_name }}
                                            @if ($slot->room_label)
                                                &bull; Ruang {{ $slot->room_label }}
                                            @endif
                                        </p>
                                    </div>
                                    @can('schedules.manage')
                                        <div class="flex items-center gap-1">
                                            <button type="button" @click="editingSlot = !editingSlot" class="text-[11px] font-medium text-pondok-900 hover:underline">Ubah</button>
                                            <form method="POST" action="{{ route('academic.schedules.destroy', $slot) }}" onsubmit="return confirm('Hapus slot jadwal ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-[11px] font-medium text-[#DC2626] hover:underline">Hapus</button>
                                            </form>
                                        </div>
                                    @endcan
                                </div>

                                @can('schedules.manage')
                                    <form x-show="editingSlot" x-cloak method="POST" action="{{ route('academic.schedules.update', $slot) }}" class="mt-2 space-y-2 border-t border-[#E2E8F0] pt-2">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="expected_updated_at" value="{{ $slot->updated_at?->toIso8601String() }}" />
                                        <div class="grid grid-cols-3 gap-1.5">
                                            <select name="day_of_week" class="rounded border border-[#E2E8F0] bg-white px-1.5 py-1 text-xs">
                                                @foreach ($days as $optNum => $optLabel)
                                                    <option value="{{ $optNum }}" @selected($slot->day_of_week === $optNum)>{{ $optLabel }}</option>
                                                @endforeach
                                            </select>
                                            <input name="start_time" type="time" required value="{{ $slot->start_time }}" class="rounded border border-[#E2E8F0] bg-white px-1.5 py-1 text-xs" />
                                            <input name="end_time" type="time" required value="{{ $slot->end_time }}" class="rounded border border-[#E2E8F0] bg-white px-1.5 py-1 text-xs" />
                                        </div>
                                        <div class="flex items-center justify-end gap-1.5">
                                            <x-ui.button type="button" variant="secondary" size="sm" @click="editingSlot = false">Batal</x-ui.button>
                                            <x-ui.button type="submit" variant="primary" size="sm">Simpan</x-ui.button>
                                        </div>
                                    </form>
                                @endcan
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-ui.card>
        @endforeach
    </div>
</div>

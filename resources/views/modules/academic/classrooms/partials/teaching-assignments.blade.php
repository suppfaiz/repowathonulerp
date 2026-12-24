<div class="space-y-4">
    @can('teaching-assignments.manage')
        <form method="POST" action="{{ route('academic.teaching-assignments.store') }}" class="grid grid-cols-1 gap-3 rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] p-3 md:grid-cols-5">
            @csrf
            <input type="hidden" name="classroom_id" value="{{ $classroom->id }}" />
            <div>
                <label class="mb-1 block text-xs font-medium text-[#111827]">Semester <span class="text-[#DC2626]">*</span></label>
                <select name="semester_id" required class="w-full rounded-lg border border-[#E2E8F0] bg-white px-2.5 py-1.5 text-sm">
                    @foreach ($semesters as $semester)
                        <option value="{{ $semester->id }}" @selected((int) old('semester_id', $activeSemesterId) === $semester->id)>
                            {{ $semester->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-[#111827]">Mata Pelajaran <span class="text-[#DC2626]">*</span></label>
                <select name="subject_id" required class="w-full rounded-lg border border-[#E2E8F0] bg-white px-2.5 py-1.5 text-sm">
                    <option value="">Pilih mapel...</option>
                    @foreach ($unitSubjects as $subject)
                        <option value="{{ $subject->id }}" @selected((int) old('subject_id') === $subject->id)>
                            {{ $subject->code }} — {{ $subject->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-[#111827]">Guru Pengampu <span class="text-[#DC2626]">*</span></label>
                <select name="teacher_id" required class="w-full rounded-lg border border-[#E2E8F0] bg-white px-2.5 py-1.5 text-sm">
                    <option value="">Pilih guru...</option>
                    @foreach ($eligibleTeachers as $teacher)
                        <option value="{{ $teacher->id }}" @selected((int) old('teacher_id') === $teacher->id)>
                            {{ $teacher->staffMember?->full_name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-[#111827]">JP / Pekan <span class="text-[#DC2626]">*</span></label>
                <input name="weekly_hours" type="number" required min="1" max="30" value="{{ old('weekly_hours', 2) }}" class="w-full rounded-lg border border-[#E2E8F0] bg-white px-2.5 py-1.5 text-sm" />
            </div>
            <div class="flex items-end">
                <x-ui.button type="submit" variant="primary" class="w-full justify-center">Tugaskan Guru</x-ui.button>
            </div>
        </form>
    @endcan

    @if ($classroom->teachingAssignments->isEmpty())
        <x-ui.empty-state icon="user-check" title="Belum ada guru pengampu" description="Tetapkan guru mata pelajaran pada semester berjalan agar slot jadwal pelajaran dapat disusun." />
    @else
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#E2E8F0] text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-[#64748B]">
                        <th class="py-2 pr-3">Semester</th>
                        <th class="py-2 pr-3">Mata Pelajaran</th>
                        <th class="py-2 pr-3">Guru Pengampu</th>
                        <th class="py-2 pr-3">Beban JP</th>
                        @can('teaching-assignments.manage')
                            <th class="py-2 text-right">Aksi</th>
                        @endcan
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    @foreach ($classroom->teachingAssignments as $assignment)
                        <tr>
                            <td class="py-2 pr-3 text-xs text-[#475569]">{{ $assignment->semester?->name }}</td>
                            <td class="py-2 pr-3 font-medium text-[#111827]">
                                <span class="font-mono text-xs text-pondok-900">{{ $assignment->subject?->code }}</span>
                                {{ $assignment->subject?->name }}
                            </td>
                            <td class="py-2 pr-3 text-sm text-[#111827]">{{ $assignment->teacher?->staffMember?->full_name }}</td>
                            <td class="py-2 pr-3 text-xs text-[#111827]">{{ $assignment->weekly_hours }} JP/pekan</td>
                            @can('teaching-assignments.manage')
                                <td class="py-2 text-right">
                                    <form method="POST" action="{{ route('academic.teaching-assignments.destroy', $assignment) }}" onsubmit="return confirm('Hapus penugasan guru ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <x-ui.button type="submit" variant="danger" size="sm">Hapus</x-ui.button>
                                    </form>
                                </td>
                            @endcan
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

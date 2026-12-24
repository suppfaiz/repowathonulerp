<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2 text-xs text-[#475569]">
            <span class="font-semibold text-pondok-900">{{ $activeEnrollments->count() }} / {{ $classroom->capacity }}</span>
            <span>santri aktif di rombel ini</span>
        </div>
        <div class="w-full sm:w-64">
            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari santri atau NIS di kelas ini..."
                class="w-full rounded-lg border border-[#E2E8F0] px-3 py-1.5 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none"
            />
        </div>
    </div>

    @can('enrollments.manage')
        <form method="POST" action="{{ route('academic.enrollments.store') }}" class="grid grid-cols-1 gap-3 rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] p-3 md:grid-cols-4">
            @csrf
            <input type="hidden" name="classroom_id" value="{{ $classroom->id }}" />
            <div class="md:col-span-2">
                <label class="mb-1 block text-xs font-medium text-[#111827]">Tempatkan Santri Aktif <span class="text-[#DC2626]">*</span></label>
                <select name="student_id" required class="w-full rounded-lg border border-[#E2E8F0] bg-white px-2.5 py-1.5 text-sm">
                    <option value="">Pilih santri yang belum memiliki kelas di unit ini...</option>
                    @foreach ($eligibleStudents as $candidate)
                        <option value="{{ $candidate->id }}">
                            {{ $candidate->nis }} — {{ $candidate->full_name }} ({{ $candidate->gender }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-[#111827]">Tanggal Efektif</label>
                <input name="started_at" type="date" value="{{ now()->toDateString() }}" class="w-full rounded-lg border border-[#E2E8F0] bg-white px-2.5 py-1.5 text-sm" />
            </div>
            <div class="flex items-end">
                <x-ui.button type="submit" variant="primary" class="w-full justify-center">Tempatkan ke Kelas</x-ui.button>
            </div>
        </form>
    @endcan

    @if ($activeEnrollments->isEmpty())
        <x-ui.empty-state icon="users" title="Belum ada santri di kelas ini" description="Pilih santri aktif pada formulir di atas untuk menempatkan ke rombel ini." />
    @else
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#E2E8F0] text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-[#64748B]">
                        <th class="py-2 pr-3">NIS</th>
                        <th class="py-2 pr-3">Nama Santri</th>
                        <th class="py-2 pr-3">L/P</th>
                        <th class="py-2 pr-3">Mulai Aktif</th>
                        @can('enrollments.manage')
                            <th class="py-2 text-right">Pindah Kelas</th>
                        @endcan
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    @foreach ($activeEnrollments as $enrollment)
                        <tr>
                            <td class="py-2 pr-3 font-mono text-xs font-semibold text-pondok-900">{{ $enrollment->student?->nis }}</td>
                            <td class="py-2 pr-3 font-medium text-[#111827]">
                                @if ($enrollment->student)
                                    <a href="{{ route('master-data.students.show', $enrollment->student) }}" class="hover:text-pondok-900 hover:underline">
                                        {{ $enrollment->student->full_name }}
                                    </a>
                                @endif
                            </td>
                            <td class="py-2 pr-3 text-xs text-[#475569]">{{ $enrollment->student?->gender }}</td>
                            <td class="py-2 pr-3 text-xs text-[#475569]">{{ $enrollment->started_at?->format('d M Y') }}</td>
                            @can('enrollments.manage')
                                <td class="py-2 text-right">
                                    @if ($transferTargets->isNotEmpty())
                                        <form method="POST" action="{{ route('academic.enrollments.transfer', $enrollment) }}" class="inline-flex items-center gap-1.5">
                                            @csrf
                                            <select name="target_classroom_id" required class="rounded border border-[#E2E8F0] bg-white px-2 py-1 text-xs">
                                                <option value="">Pindah ke...</option>
                                                @foreach ($transferTargets as $target)
                                                    <option value="{{ $target->id }}">{{ $target->name }}</option>
                                                @endforeach
                                            </select>
                                            <x-ui.button type="submit" variant="secondary" size="sm">Pindahkan</x-ui.button>
                                        </form>
                                    @else
                                        <span class="text-xs italic text-[#94A3B8]">Tidak ada kelas tujuan</span>
                                    @endif
                                </td>
                            @endcan
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

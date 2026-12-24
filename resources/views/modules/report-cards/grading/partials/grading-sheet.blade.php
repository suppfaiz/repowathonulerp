<div class="space-y-4">
    <x-ui.card>
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
                <label class="mb-1 block text-xs font-medium text-[#111827]">Semester Penilaian</label>
                <select wire:model.live="selectedSemesterId" class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm">
                    @foreach ($semesters as $semester)
                        <option value="{{ $semester->id }}">
                            {{ $semester->academicYear?->name }} — {{ $semester->name }}
                            @if ($semester->is_active) (Aktif) @endif
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-[#111827]">Penugasan Kelas &amp; Mata Pelajaran Anda</label>
                <select wire:model.live="selectedAssignmentPublicId" class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm">
                    @forelse ($assignments as $assignment)
                        <option value="{{ $assignment->public_id }}">
                            {{ $assignment->classroom?->name }} — {{ $assignment->subject?->name }} ({{ $assignment->classroom?->educationUnit?->code }})
                        </option>
                    @empty
                        <option value="">Tidak ada penugasan mengajar aktif pada semester ini</option>
                    @endforelse
                </select>
            </div>
        </div>
    </x-ui.card>

    @if (! $activeAssignment)
        <x-ui.empty-state
            title="Belum Ada Penugasan Mengajar"
            description="Anda tidak memiliki penugasan kelas/mata pelajaran aktif pada semester yang dipilih."
        />
    @elseif ($schemeError)
        <div class="rounded-xl border border-[#FDE68A] bg-[#FFFBEB] p-4 text-sm text-[#92400E]">
            {{ $schemeError }}
        </div>
    @elseif ($enrollments->isEmpty())
        <x-ui.empty-state
            title="Belum Ada Santri Aktif"
            description="Rombel {{ $activeAssignment->classroom?->name }} belum memiliki santri berstatus aktif."
        />
    @else
        <x-ui.card>
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E8F0] pb-3">
                <div>
                    <h2 class="text-base font-bold text-pondok-900">
                        {{ $activeAssignment->subject?->name }} &bull; {{ $activeAssignment->classroom?->name }}
                    </h2>
                    <p class="text-xs text-[#64748B]">
                        Skema: <strong>{{ $scheme?->name }}</strong> &bull;
                        Komponen:
                        @foreach ($scheme?->components ?? [] as $comp)
                            {{ $comp->name }} ({{ $comp->weight_percent }}%)@if (! $loop->last), @endif
                        @endforeach
                    </p>
                </div>

                @can('enterForAssignment', [\App\Modules\RaporOnline\Models\SubjectScore::class, $activeAssignment])
                    <form method="POST" action="{{ route('report-cards.grading.submit', $activeAssignment) }}">
                        @csrf
                        <x-ui.button type="submit" size="sm" variant="secondary">Ajukan Semua Nilai Ke Wali Kelas</x-ui.button>
                    </form>
                @endcan
            </div>

            <form method="POST" action="{{ route('report-cards.grading.save', $activeAssignment) }}">
                @csrf
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-[#E2E8F0] text-sm">
                        <thead class="bg-[#F8FAFC] text-left text-xs font-semibold uppercase tracking-wide text-[#64748B]">
                            <tr>
                                <th class="px-3 py-2.5">Santri</th>
                                @foreach ($scheme?->components ?? [] as $comp)
                                    <th class="px-2 py-2.5 text-center">{{ $comp->code }} ({{ $comp->weight_percent }}%)</th>
                                @endforeach
                                <th class="px-3 py-2.5 text-center">Nilai Akhir</th>
                                <th class="px-3 py-2.5 text-center">Predikat</th>
                                <th class="px-3 py-2.5">Catatan Capaian</th>
                                <th class="px-3 py-2.5 text-center">Status Rapor</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2E8F0] bg-white">
                            @foreach ($enrollments as $rowIndex => $enrollment)
                                @php
                                    $score = $existingScores->get($enrollment->id);
                                    $compMap = $score ? $score->componentScores->keyBy('assessment_component_id') : collect();
                                    $isEditable = ! $score?->reportCard || $score->reportCard->isEditableByTeacher();
                                @endphp
                                <tr>
                                    <td class="px-3 py-2.5">
                                        <p class="font-medium text-[#111827]">{{ $enrollment->student?->full_name }}</p>
                                        <p class="text-xs font-mono text-[#64748B]">{{ $enrollment->student?->nis }}</p>
                                        <input type="hidden" name="rows[{{ $rowIndex }}][student_enrollment_id]" value="{{ $enrollment->id }}" />
                                    </td>
                                    @foreach ($scheme?->components ?? [] as $comp)
                                        @php
                                            $existingVal = $compMap->get($comp->id)?->score;
                                        @endphp
                                        <td class="px-2 py-2 text-center">
                                            <input
                                                type="number"
                                                name="rows[{{ $rowIndex }}][scores][{{ $comp->id }}]"
                                                value="{{ old("rows.{$rowIndex}.scores.{$comp->id}", $existingVal !== null ? number_format((float) $existingVal, 2, '.', '') : '0') }}"
                                                min="0"
                                                max="100"
                                                step="0.01"
                                                @disabled(! $isEditable)
                                                required
                                                class="w-20 rounded border border-[#E2E8F0] px-2 py-1 text-center text-xs disabled:bg-[#F1F5F9]"
                                            />
                                        </td>
                                    @endforeach
                                    <td class="px-3 py-2.5 text-center font-bold text-pondok-900">
                                        {{ $score?->final_score !== null ? number_format((float) $score->final_score, 2) : '-' }}
                                    </td>
                                    <td class="px-3 py-2.5 text-center">
                                        @if ($score?->predicate_letter)
                                            <x-ui.badge tone="info">{{ $score->predicate_letter }}</x-ui.badge>
                                        @else
                                            <span class="text-xs text-[#94A3B8]">-</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2">
                                        <input
                                            type="text"
                                            name="rows[{{ $rowIndex }}][competency_notes]"
                                            value="{{ old("rows.{$rowIndex}.competency_notes", $score?->competency_notes) }}"
                                            maxlength="1000"
                                            @disabled(! $isEditable)
                                            placeholder="Deskripsi singkat capaian..."
                                            class="w-48 rounded border border-[#E2E8F0] px-2 py-1 text-xs disabled:bg-[#F1F5F9]"
                                        />
                                    </td>
                                    <td class="px-3 py-2.5 text-center">
                                        @if ($score?->reportCard && ! $isEditable)
                                            <x-ui.badge tone="warning">{{ $score->reportCard->statusLabel() }} (Terkunci)</x-ui.badge>
                                        @elseif ($score?->is_submitted)
                                            <x-ui.badge tone="success">Diajukan</x-ui.badge>
                                        @else
                                            <x-ui.badge tone="neutral">Draf</x-ui.badge>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @can('enterForAssignment', [\App\Modules\RaporOnline\Models\SubjectScore::class, $activeAssignment])
                    <div class="mt-4 flex flex-wrap justify-end gap-2">
                        <x-ui.button type="submit" variant="primary">Simpan Nilai Draf</x-ui.button>
                        <x-ui.button type="submit" name="submit_now" value="1" variant="secondary">Simpan &amp; Ajukan</x-ui.button>
                    </div>
                @endcan
            </form>
        </x-ui.card>
    @endif
</div>

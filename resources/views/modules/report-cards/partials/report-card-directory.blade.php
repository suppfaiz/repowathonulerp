<div class="space-y-4">
    <x-ui.card>
        <div class="grid grid-cols-1 gap-3 md:grid-cols-5">
            <div>
                <label class="mb-1 block text-xs font-medium text-[#111827]">Semester</label>
                <select wire:model.live="semesterId" class="w-full rounded-lg border border-[#E2E8F0] bg-white px-2.5 py-2 text-xs">
                    @foreach ($semesters as $semester)
                        <option value="{{ $semester->id }}">{{ $semester->academicYear?->code }} — {{ $semester->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-[#111827]">Unit Pendidikan</label>
                <select wire:model.live="educationUnitId" class="w-full rounded-lg border border-[#E2E8F0] bg-white px-2.5 py-2 text-xs">
                    <option value="">Semua Unit</option>
                    @foreach ($units as $unit)
                        <option value="{{ $unit->id }}">{{ $unit->code }} — {{ $unit->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-[#111827]">Kelas / Rombel</label>
                <select wire:model.live="classroomId" class="w-full rounded-lg border border-[#E2E8F0] bg-white px-2.5 py-2 text-xs">
                    <option value="">Semua Kelas</option>
                    @foreach ($classrooms as $classroom)
                        <option value="{{ $classroom->id }}">{{ $classroom->name }} ({{ $classroom->educationUnit?->code }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-[#111827]">Status Rapor</label>
                <select wire:model.live="statusFilter" class="w-full rounded-lg border border-[#E2E8F0] bg-white px-2.5 py-2 text-xs">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $statusKey => $statusLabel)
                        <option value="{{ $statusKey }}">{{ $statusLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-[#111827]">Cari Santri / NIS</label>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Nama atau NIS..." class="w-full rounded-lg border border-[#E2E8F0] bg-white px-2.5 py-2 text-xs" />
            </div>
        </div>

        @if ($selectedClassroom && $semesterId)
            <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-[#E2E8F0] pt-3">
                <div class="text-xs text-[#64748B]">
                    Aksi Massal Rombel <strong class="text-pondok-900">{{ $selectedClassroom->name }}</strong>
                </div>
                <div class="flex flex-wrap gap-2">
                    <x-ui.button type="button" size="sm" variant="secondary" wire:click="initializeClassroomCards">Siapkan Draf Rapor</x-ui.button>
                    @can('verifyClassroom', [\App\Modules\RaporOnline\Models\ReportCard::class, $selectedClassroom])
                        <form method="POST" action="{{ route('report-cards.classrooms.verify-all', $selectedClassroom) }}">
                            @csrf
                            <input type="hidden" name="semester_id" value="{{ $semesterId }}" />
                            <x-ui.button type="submit" size="sm" variant="secondary">Verifikasi Semua</x-ui.button>
                        </form>
                    @endcan
                    @can('report-cards.approve')
                        <form method="POST" action="{{ route('report-cards.classrooms.approve-all', $selectedClassroom) }}">
                            @csrf
                            <input type="hidden" name="semester_id" value="{{ $semesterId }}" />
                            <x-ui.button type="submit" size="sm" variant="secondary">Setujui Semua</x-ui.button>
                        </form>
                    @endcan
                    @can('report-cards.finalize')
                        <form method="POST" action="{{ route('report-cards.classrooms.finalize-all', $selectedClassroom) }}">
                            @csrf
                            <input type="hidden" name="semester_id" value="{{ $semesterId }}" />
                            <x-ui.button type="submit" size="sm" variant="primary">Finalisasi Semua</x-ui.button>
                        </form>
                    @endcan
                    @can('report-cards.publish')
                        <form method="POST" action="{{ route('report-cards.classrooms.publish-all', $selectedClassroom) }}">
                            @csrf
                            <input type="hidden" name="semester_id" value="{{ $semesterId }}" />
                            <x-ui.button type="submit" size="sm" variant="primary">Publikasi Semua</x-ui.button>
                        </form>
                    @endcan
                </div>
            </div>
        @endif
    </x-ui.card>

    <x-ui.card>
        @if ($cards->isEmpty())
            <x-ui.empty-state
                title="Belum Ada Data Rapor"
                description="Pilih kelas &amp; semester lalu klik Siapkan Draf Rapor, atau mulai input nilai pada menu Input Nilai Guru."
            />
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#E2E8F0] text-sm">
                    <thead class="bg-[#F8FAFC] text-left text-xs font-semibold uppercase tracking-wide text-[#64748B]">
                        <tr>
                            <th class="px-3 py-2.5">Santri</th>
                            <th class="px-3 py-2.5">Unit &amp; Kelas</th>
                            <th class="px-3 py-2.5 text-center">Rata-rata</th>
                            <th class="px-3 py-2.5 text-center">Absensi (S/I/A)</th>
                            <th class="px-3 py-2.5 text-center">Status</th>
                            <th class="px-3 py-2.5 text-center">Revisi</th>
                            <th class="px-3 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0] bg-white">
                        @foreach ($cards as $card)
                            @php
                                $tone = match ($card->status) {
                                    \App\Modules\RaporOnline\Models\ReportCard::STATUS_PUBLISHED => 'success',
                                    \App\Modules\RaporOnline\Models\ReportCard::STATUS_FINALIZED => 'info',
                                    \App\Modules\RaporOnline\Models\ReportCard::STATUS_APPROVED => 'info',
                                    \App\Modules\RaporOnline\Models\ReportCard::STATUS_VERIFIED => 'warning',
                                    default => 'neutral',
                                };
                            @endphp
                            <tr>
                                <td class="px-3 py-2.5">
                                    <p class="font-semibold text-[#111827]">{{ $card->student?->full_name }}</p>
                                    <p class="font-mono text-xs text-[#64748B]">{{ $card->student?->nis }}</p>
                                </td>
                                <td class="px-3 py-2.5 text-xs">
                                    <p class="font-medium text-[#111827]">{{ $card->classroom?->name }}</p>
                                    <p class="text-[#64748B]">{{ $card->educationUnit?->code }} &bull; {{ $card->semester?->name }}</p>
                                </td>
                                <td class="px-3 py-2.5 text-center font-bold text-pondok-900">
                                    {{ $card->final_average !== null ? number_format((float) $card->final_average, 2) : '-' }}
                                </td>
                                <td class="px-3 py-2.5 text-center text-xs font-mono text-[#64748B]">
                                    {{ $card->sick_days }} / {{ $card->excused_days }} / {{ $card->unexcused_days }}
                                </td>
                                <td class="px-3 py-2.5 text-center">
                                    <x-ui.badge :tone="$tone">{{ $card->statusLabel() }}</x-ui.badge>
                                </td>
                                <td class="px-3 py-2.5 text-center text-xs font-mono">
                                    @if ($card->revision_number > 0)
                                        <x-ui.badge tone="warning">Rev #{{ $card->revision_number }}</x-ui.badge>
                                    @else
                                        <span class="text-[#94A3B8]">-</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('report-cards.show', $card) }}" class="rounded-lg border border-[#E2E8F0] px-2.5 py-1 text-xs font-medium text-pondok-900 hover:bg-[#F8FAFC]">Detail</a>
                                        @can('exportPdf', $card)
                                            <a href="{{ route('report-cards.pdf', $card) }}" target="_blank" class="rounded-lg bg-pondok-900 px-2.5 py-1 text-xs font-medium text-white hover:bg-[#064735]">PDF</a>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $cards->links() }}
            </div>
        @endif
    </x-ui.card>
</div>

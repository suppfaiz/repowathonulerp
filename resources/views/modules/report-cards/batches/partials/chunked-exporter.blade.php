<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="lg:col-span-1">
        <x-ui.card title="Mulai Paket Cetak Massal" subtitle="Pilih rombel, semester, dan ukuran potongan per langkah.">
            <form wire:submit="startBatch" class="space-y-3">
                <div>
                    <label class="mb-1 block text-xs font-medium text-[#111827]">Semester <span class="text-[#DC2626]">*</span></label>
                    <select wire:model="selectedSemesterId" required class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm">
                        @foreach ($semesters as $semester)
                            <option value="{{ $semester->id }}">{{ $semester->academicYear?->code }} — {{ $semester->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium text-[#111827]">Kelas / Rombel <span class="text-[#DC2626]">*</span></label>
                    <select wire:model="selectedClassroomId" required class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm">
                        <option value="">Pilih Kelas...</option>
                        @foreach ($classrooms as $classroom)
                            <option value="{{ $classroom->id }}">{{ $classroom->name }} ({{ $classroom->educationUnit?->code }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium text-[#111827]">Ukuran Chunk (1–10 santri per langkah)</label>
                    <input type="number" wire:model="chunkSize" min="1" max="10" required class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
                </div>

                <x-ui.button type="submit" class="w-full justify-center">Buat Batch Ekspor PDF</x-ui.button>
            </form>

            @if ($activeBatch)
                <div class="mt-4 rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] p-3 space-y-2">
                    <div class="flex items-center justify-between text-xs font-semibold text-pondok-900">
                        <span>Progres Batch Aktif</span>
                        <span>{{ $activeBatch->processed_count }} / {{ $activeBatch->total_count }} ({{ $activeBatch->progressPercent() }}%)</span>
                    </div>
                    <div class="h-2 w-full overflow-hidden rounded-full bg-[#E2E8F0]">
                        <div class="h-full bg-pondok-900 transition-all" style="width: {{ $activeBatch->progressPercent() }}%"></div>
                    </div>

                    @if ($activeBatch->status !== \App\Modules\RaporOnline\Models\ReportCardPdfBatch::STATUS_COMPLETED)
                        <x-ui.button type="button" wire:click="processChunk" size="sm" class="w-full justify-center">Proses Chunk Berikutnya ({{ $activeBatch->chunk_size }} Rapor)</x-ui.button>
                    @else
                        <a href="{{ route('report-cards.batches.download', $activeBatch) }}" class="inline-flex w-full items-center justify-center rounded-lg bg-[#16A34A] px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-700">
                            Unduh Arsip ZIP Rapor Kelas
                        </a>
                    @endif
                </div>
            @endif
        </x-ui.card>
    </div>

    <div class="lg:col-span-2">
        <x-ui.card title="Riwayat Batch Ekspor PDF" subtitle="Arsip ZIP disimpan di penyimpanan privat dan dibersihkan otomatis setelah 7 hari.">
            @if ($recentBatches->isEmpty())
                <x-ui.empty-state title="Belum Ada Batch Ekspor PDF" description="Mulai batch ekspor baru di panel sebelah kiri setelah rapor kelas berstatus Finalisasi atau Publikasi." />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-[#E2E8F0] text-xs">
                        <thead class="bg-[#F8FAFC] text-left uppercase tracking-wide text-[#64748B]">
                            <tr>
                                <th class="px-3 py-2">Kelas &amp; Semester</th>
                                <th class="px-3 py-2 text-center">Progres</th>
                                <th class="px-3 py-2 text-center">Status</th>
                                <th class="px-3 py-2 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2E8F0] bg-white">
                            @foreach ($recentBatches as $batch)
                                <tr>
                                    <td class="px-3 py-2.5">
                                        <p class="font-semibold text-[#111827]">{{ $batch->classroom?->name }}</p>
                                        <p class="text-[#64748B]">{{ $batch->semester?->name }} &bull; Diminta oleh {{ $batch->requester?->name ?? '-' }}</p>
                                    </td>
                                    <td class="px-3 py-2.5 text-center font-mono">
                                        {{ $batch->processed_count }} / {{ $batch->total_count }} ({{ $batch->progressPercent() }}%)
                                    </td>
                                    <td class="px-3 py-2.5 text-center">
                                        @php
                                            $tone = match ($batch->status) {
                                                'completed' => 'success',
                                                'failed' => 'danger',
                                                'processing' => 'warning',
                                                default => 'neutral',
                                            };
                                        @endphp
                                        <x-ui.badge :tone="$tone">{{ \App\Modules\RaporOnline\Models\ReportCardPdfBatch::STATUS_LABELS[$batch->status] ?? $batch->status }}</x-ui.badge>
                                    </td>
                                    <td class="px-3 py-2.5 text-right">
                                        @if ($batch->status !== 'completed')
                                            <form method="POST" action="{{ route('report-cards.batches.chunk', $batch) }}" class="inline">
                                                @csrf
                                                <x-ui.button type="submit" size="sm" variant="secondary">Proses Chunk</x-ui.button>
                                            </form>
                                        @elseif ($batch->archive_path)
                                            <a href="{{ route('report-cards.batches.download', $batch) }}" class="inline-flex items-center rounded-lg bg-pondok-900 px-2.5 py-1 text-xs font-semibold text-white hover:bg-[#064735]">Unduh ZIP</a>
                                        @else
                                            <span class="text-[#94A3B8]">Kedaluwarsa</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>
    </div>
</div>

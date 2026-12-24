<x-layouts.app title="Kenaikan Kelas & Kelulusan" :breadcrumbs="[['label' => 'Akademik'], ['label' => 'Kenaikan & Kelulusan']]">
    <div>
        <h1 class="text-xl font-bold text-[#111827]">Kenaikan Kelas &amp; Kelulusan Massal</h1>
        <p class="text-sm text-[#64748B]">Proses perpindahan santri antar tahun ajaran atau kelulusan secara atomik dan teraudit per kelas asal.</p>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] p-4 text-sm text-[#991B1B]">
            <p class="font-semibold">Proses batch dibatalkan (tidak ada data yang berubah):</p>
            <ul class="mt-1 list-disc pl-5 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <x-ui.card title="1. Pilih Kelas Asal" subtitle="Pilih rombel yang memiliki santri aktif untuk diproses.">
        <form method="GET" action="{{ route('academic.progression.index') }}" class="flex flex-wrap items-end gap-3">
            <div class="min-w-[280px] flex-1">
                <label class="mb-1 block text-xs font-medium text-[#111827]">Kelas Asal</label>
                <select name="source_classroom_id" class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm">
                    @foreach ($classrooms as $room)
                        <option value="{{ $room->id }}" @selected($selectedSource?->id === $room->id)>
                            {{ $room->academicYear?->code }} &bull; {{ $room->educationUnit?->code }} &bull; {{ $room->name }} ({{ $room->active_enrollments_count }} santri)
                        </option>
                    @endforeach
                </select>
            </div>
            <x-ui.button type="submit" variant="primary">Muat Daftar Santri</x-ui.button>
        </form>
    </x-ui.card>

    @if ($selectedSource)
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
            <x-ui.card title="2A. Kenaikan / Tinggal Kelas" subtitle="Pindahkan santri dari {{ $selectedSource->name }} ke kelas tahun ajaran berikutnya.">
                @if ($activeEnrollments->isEmpty())
                    <x-ui.empty-state icon="users" title="Tidak ada santri aktif" description="Kelas asal ini belum memiliki santri berstatus aktif." />
                @elseif ($targetClassrooms->isEmpty())
                    <x-ui.empty-state icon="layers" title="Belum ada kelas tujuan" description="Buat kelas pada tahun ajaran berikutnya untuk unit {{ $selectedSource->educationUnit?->code }} terlebih dahulu." />
                @else
                    <form method="POST" action="{{ route('academic.progression.promote') }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="source_classroom_id" value="{{ $selectedSource->id }}" />

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-[#111827]">Kelas Tujuan (Naik Kelas)</label>
                                <select name="target_classroom_id" class="w-full rounded-lg border border-[#E2E8F0] bg-white px-2.5 py-2 text-sm">
                                    <option value="">-- Pilih kelas naik --</option>
                                    @foreach ($targetClassrooms as $target)
                                        <option value="{{ $target->id }}">
                                            {{ $target->academicYear?->code }} — {{ $target->name }} ({{ $target->active_enrollments_count }}/{{ $target->capacity }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-[#111827]">Kelas Tujuan (Tinggal Kelas)</label>
                                <select name="retained_target_classroom_id" class="w-full rounded-lg border border-[#E2E8F0] bg-white px-2.5 py-2 text-sm">
                                    <option value="">-- Opsional jika ada tinggal kelas --</option>
                                    @foreach ($targetClassrooms as $target)
                                        <option value="{{ $target->id }}">
                                            {{ $target->academicYear?->code }} — {{ $target->name }} ({{ $target->active_enrollments_count }}/{{ $target->capacity }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="max-h-72 overflow-y-auto rounded-lg border border-[#E2E8F0]">
                            <table class="min-w-full divide-y divide-[#E2E8F0] text-xs">
                                <thead class="bg-[#F8FAFC] text-left font-semibold uppercase text-[#64748B]">
                                    <tr>
                                        <th class="px-3 py-2">Santri</th>
                                        <th class="px-3 py-2 text-center">Naik Kelas</th>
                                        <th class="px-3 py-2 text-center">Tinggal Kelas</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#E2E8F0]">
                                    @foreach ($activeEnrollments as $enrollment)
                                        <tr>
                                            <td class="px-3 py-2 font-medium text-[#111827]">
                                                {{ $enrollment->student?->full_name }}
                                                <span class="block font-mono text-[11px] text-[#64748B]">{{ $enrollment->student?->nis }}</span>
                                            </td>
                                            <td class="px-3 py-2 text-center">
                                                <input type="checkbox" name="promoted_enrollment_ids[]" value="{{ $enrollment->id }}" class="rounded border-[#E2E8F0] text-pondok-900" />
                                            </td>
                                            <td class="px-3 py-2 text-center">
                                                <input type="checkbox" name="retained_enrollment_ids[]" value="{{ $enrollment->id }}" class="rounded border-[#E2E8F0] text-[#D97706]" />
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-[#111827]">Tanggal Efektif</label>
                                <input name="effective_date" type="date" value="{{ now()->toDateString() }}" class="w-full rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-sm" />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-[#111827]">Catatan Batch</label>
                                <input name="notes" type="text" maxlength="1000" placeholder="Rapat kenaikan akhir tahun" class="w-full rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-sm" />
                            </div>
                        </div>

                        <x-ui.button type="submit" variant="primary" class="w-full justify-center">Proses Kenaikan Kelas</x-ui.button>
                    </form>
                @endif
            </x-ui.card>

            <x-ui.card title="2B. Kelulusan Massal" subtitle="Tetapkan status lulus untuk santri tingkat akhir pada {{ $selectedSource->name }}.">
                @if ($activeEnrollments->isEmpty())
                    <x-ui.empty-state icon="graduation-cap" title="Tidak ada santri aktif" description="Kelas asal ini belum memiliki santri aktif untuk diluluskan." />
                @else
                    <form method="POST" action="{{ route('academic.progression.graduate') }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="source_classroom_id" value="{{ $selectedSource->id }}" />

                        <div class="max-h-72 overflow-y-auto rounded-lg border border-[#E2E8F0]">
                            <table class="min-w-full divide-y divide-[#E2E8F0] text-xs">
                                <thead class="bg-[#F8FAFC] text-left font-semibold uppercase text-[#64748B]">
                                    <tr>
                                        <th class="px-3 py-2">Lulus</th>
                                        <th class="px-3 py-2">NIS</th>
                                        <th class="px-3 py-2">Nama Santri</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#E2E8F0]">
                                    @foreach ($activeEnrollments as $enrollment)
                                        <tr>
                                            <td class="px-3 py-2">
                                                <input type="checkbox" name="enrollment_ids[]" value="{{ $enrollment->id }}" class="rounded border-[#E2E8F0] text-pondok-900" />
                                            </td>
                                            <td class="px-3 py-2 font-mono text-pondok-900">{{ $enrollment->student?->nis }}</td>
                                            <td class="px-3 py-2 font-medium text-[#111827]">{{ $enrollment->student?->full_name }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-[#111827]">Tanggal Kelulusan</label>
                                <input name="effective_date" type="date" value="{{ now()->toDateString() }}" class="w-full rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-sm" />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-[#111827]">Catatan Kelulusan</label>
                                <input name="notes" type="text" maxlength="1000" placeholder="Wisuda santri angkatan..." class="w-full rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-sm" />
                            </div>
                        </div>

                        <x-ui.button type="submit" variant="primary" class="w-full justify-center" onclick="return confirm('Tetapkan santri terpilih sebagai LULUS?')">Proses Kelulusan Massal</x-ui.button>
                    </form>
                @endif
            </x-ui.card>
        </div>
    @endif

    <x-ui.card title="Riwayat Batch Kenaikan &amp; Kelulusan" subtitle="Log 15 eksekusi batch terakhir beserta operator dan ringkasan jumlah santri.">
        @if ($recentBatches->isEmpty())
            <p class="text-xs italic text-[#64748B]">Belum ada riwayat batch kenaikan atau kelulusan.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#E2E8F0] text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase tracking-wide text-[#64748B]">
                            <th class="py-2 pr-3">Waktu</th>
                            <th class="py-2 pr-3">Jenis</th>
                            <th class="py-2 pr-3">Kelas Asal &rarr; Tujuan</th>
                            <th class="py-2 pr-3">Ringkasan</th>
                            <th class="py-2">Pelaksana</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0] text-xs">
                        @foreach ($recentBatches as $batch)
                            <tr>
                                <td class="py-2 pr-3 text-[#475569]">{{ $batch->executed_at?->format('d M Y H:i') }}</td>
                                <td class="py-2 pr-3">
                                    <x-ui.badge :variant="$batch->action_type === 'graduate' ? 'success' : 'info'">
                                        {{ \App\Modules\ManajemenAkademik\Models\AcademicProgressionBatch::ACTION_LABELS[$batch->action_type] ?? $batch->action_type }}
                                    </x-ui.badge>
                                </td>
                                <td class="py-2 pr-3 text-[#111827]">
                                    {{ $batch->sourceClassroom?->name }}
                                    @if ($batch->targetClassroom)
                                        &rarr; {{ $batch->targetClassroom->name }}
                                    @endif
                                </td>
                                <td class="py-2 pr-3 text-[#111827]">
                                    Total {{ $batch->total_processed }}
                                    @if ($batch->action_type === 'promote')
                                        ({{ $batch->promoted_count }} naik, {{ $batch->retained_count }} tinggal)
                                    @else
                                        ({{ $batch->graduated_count }} lulus)
                                    @endif
                                </td>
                                <td class="py-2 text-[#475569]">{{ $batch->executor?->name ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>
</x-layouts.app>

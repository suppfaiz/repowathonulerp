<x-layouts.app title="Detail Rapor Santri" :breadcrumbs="[['label' => 'Rapor Online'], ['label' => 'Verifikasi &amp; Rapor', 'url' => route('report-cards.index')], ['label' => $reportCard->student?->full_name ?? 'Detail']]">
    @php
        $tone = match ($reportCard->status) {
            \App\Modules\RaporOnline\Models\ReportCard::STATUS_PUBLISHED => 'success',
            \App\Modules\RaporOnline\Models\ReportCard::STATUS_FINALIZED, \App\Modules\RaporOnline\Models\ReportCard::STATUS_APPROVED => 'info',
            \App\Modules\RaporOnline\Models\ReportCard::STATUS_VERIFIED => 'warning',
            default => 'neutral',
        };
        $expectedTs = $reportCard->updated_at?->toIso8601String();
    @endphp

    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-xl font-bold text-[#111827]">{{ $reportCard->student?->full_name }}</h1>
                <x-ui.badge :tone="$tone">{{ $reportCard->statusLabel() }}</x-ui.badge>
                @if ($reportCard->revision_number > 0)
                    <x-ui.badge tone="warning">Revisi #{{ $reportCard->revision_number }}</x-ui.badge>
                @endif
            </div>
            <p class="mt-1 text-xs text-[#64748B]">
                NIS: <span class="font-mono">{{ $reportCard->student?->nis }}</span> &bull;
                Unit: <strong>{{ $reportCard->educationUnit?->name }}</strong> &bull;
                Kelas: <strong>{{ $reportCard->classroom?->name }}</strong> &bull;
                {{ $reportCard->academicYear?->name }} ({{ $reportCard->semester?->name }})
                @if ($reportCard->document_number)
                    &bull; No. Dokumen: <span class="font-mono text-pondok-900">{{ $reportCard->document_number }}</span>
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @can('exportPdf', $reportCard)
                <a href="{{ route('report-cards.pdf', $reportCard) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-lg border border-[#E2E8F0] bg-white px-3 py-1.5 text-xs font-semibold text-pondok-900 hover:bg-[#F8FAFC]">
                    <x-icon name="printer" class="h-4 w-4" />
                    Unduh PDF
                </a>
            @endcan

            @if ($reportCard->verification_token && $reportCard->isLocked())
                <a href="{{ route('report-cards.verify-qr', $reportCard->verification_token) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-lg border border-[#E2E8F0] bg-white px-3 py-1.5 text-xs font-semibold text-pondok-900 hover:bg-[#F8FAFC]">
                    <x-icon name="qr-code" class="h-4 w-4" />
                    Halaman QR Publik
                </a>
            @endif
        </div>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] p-4 text-sm text-[#991B1B]">
            <ul class="list-disc pl-5 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 space-y-6">
            <x-ui.card title="Rekap Nilai Mata Pelajaran" subtitle="Terhitung otomatis dari komponen bobot aktif ({{ $completeness['recorded_count'] }}/{{ $completeness['assigned_count'] }} mapel terisi, {{ $completeness['submitted_count'] }} diajukan).">
                @if ($completeness['missing_subjects'] !== [])
                    <div class="mb-3 rounded-lg border border-[#FDE68A] bg-[#FFFBEB] p-3 text-xs text-[#92400E]">
                        Mata pelajaran belum memiliki nilai: {{ implode(', ', $completeness['missing_subjects']) }}.
                    </div>
                @endif

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-[#E2E8F0] text-sm">
                        <thead class="bg-[#F8FAFC] text-left text-xs font-semibold uppercase text-[#64748B]">
                            <tr>
                                <th class="px-3 py-2">Mata Pelajaran</th>
                                <th class="px-3 py-2">Rincian Komponen</th>
                                <th class="px-3 py-2 text-center">Nilai Akhir</th>
                                <th class="px-3 py-2 text-center">Predikat</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2E8F0] bg-white">
                            @forelse ($reportCard->subjectScores as $ss)
                                <tr>
                                    <td class="px-3 py-2.5">
                                        <p class="font-semibold text-[#111827]">{{ $ss->subject?->name }}</p>
                                        <p class="text-xs text-[#64748B]">Guru: {{ $ss->teacher?->staffMember?->full_name ?? '-' }}</p>
                                    </td>
                                    <td class="px-3 py-2.5 text-xs text-[#64748B]">
                                        @foreach ($ss->componentScores as $cs)
                                            <span class="mr-2 inline-block">{{ $cs->assessmentComponent?->code }}: <strong class="text-[#111827]">{{ number_format((float) $cs->score, 0) }}</strong></span>
                                        @endforeach
                                        @if ($ss->competency_notes)
                                            <p class="mt-1 italic">{{ $ss->competency_notes }}</p>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2.5 text-center font-bold text-pondok-900">
                                        {{ $ss->final_score !== null ? number_format((float) $ss->final_score, 2) : '-' }}
                                    </td>
                                    <td class="px-3 py-2.5 text-center">
                                        <x-ui.badge tone="info">{{ $ss->predicate_letter ?? '-' }}</x-ui.badge>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-3 py-6 text-center text-xs text-[#64748B]">Belum ada nilai mata pelajaran yang diinput.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot class="bg-[#F8FAFC] text-xs font-bold text-pondok-900">
                            <tr>
                                <td colspan="2" class="px-3 py-2 text-right">Rata-rata Akhir Rapor</td>
                                <td class="px-3 py-2 text-center">{{ $reportCard->final_average !== null ? number_format((float) $reportCard->final_average, 2) : '-' }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </x-ui.card>

            @if ($reportCard->isLocked())
                @can('revise', $reportCard)
                    <x-ui.card title="Revisi Pasca-Finalisasi Teraudit" subtitle="Perubahan nilai rapor final wajib menyertakan alasan resmi dan tercatat permanen di log revisi.">
                        <form method="POST" action="{{ route('report-cards.revise', $reportCard) }}" class="space-y-3" x-data="{ selectedSubjectId: '{{ $reportCard->subjectScores->first()?->id }}' }">
                            @csrf
                            <input type="hidden" name="expected_updated_at" value="{{ $expectedTs }}" />
                            <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-[#111827]">Mata Pelajaran</label>
                                    <select name="subject_score_id" x-model="selectedSubjectId" required class="w-full rounded-lg border border-[#E2E8F0] px-2.5 py-2 text-xs">
                                        @foreach ($reportCard->subjectScores as $ss)
                                            <option value="{{ $ss->id }}">{{ $ss->subject?->name }} ({{ number_format((float) $ss->final_score, 2) }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-[#111827]">Komponen Penilaian</label>
                                    <select name="assessment_component_id" required class="w-full rounded-lg border border-[#E2E8F0] px-2.5 py-2 text-xs">
                                        @foreach ($reportCard->subjectScores->flatMap->componentScores->unique('assessment_component_id') as $cs)
                                            <option value="{{ $cs->assessment_component_id }}">{{ $cs->assessmentComponent?->name }} ({{ $cs->assessmentComponent?->code }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-[#111827]">Nilai Baru (0–100)</label>
                                    <input type="number" name="new_score" min="0" max="100" step="0.01" required class="w-full rounded-lg border border-[#E2E8F0] px-2.5 py-2 text-xs" />
                                </div>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-[#111827]">Alasan Revisi Resmi <span class="text-[#DC2626]">*</span></label>
                                <textarea name="reason" rows="2" required minlength="10" placeholder="Jelaskan dasar koreksi nilai pasca-finalisasi..." class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-xs"></textarea>
                            </div>
                            <div class="flex justify-end">
                                <x-ui.button type="submit" variant="danger" size="sm">Simpan Revisi Teraudit</x-ui.button>
                            </div>
                        </form>
                    </x-ui.card>
                @endcan
            @endif

            @if ($reportCard->revisions->isNotEmpty())
                <x-ui.card title="Riwayat Revisi Dokumen">
                    <div class="space-y-2 text-xs">
                        @foreach ($reportCard->revisions as $rev)
                            <div class="rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] p-3">
                                <div class="flex items-center justify-between font-semibold text-pondok-900">
                                    <span>Revisi #{{ $rev->revision_number }} — {{ $rev->field_label }}</span>
                                    <span class="text-[#64748B]">{{ $rev->revised_at?->format('d M Y H:i') }}</span>
                                </div>
                                <p class="mt-1 text-[#111827]">Nilai lama: <span class="line-through text-[#DC2626]">{{ $rev->old_value }}</span> &rarr; Nilai baru: <strong class="text-[#16A34A]">{{ $rev->new_value }}</strong></p>
                                <p class="mt-0.5 text-[#64748B]">Alasan: {{ $rev->reason }} (Oleh: {{ $rev->reviser?->name ?? '-' }})</p>
                            </div>
                        @endforeach
                    </div>
                </x-ui.card>
            @endif
        </div>

        <div class="space-y-6">
            <x-ui.card title="Kehadiran, Sikap &amp; Catatan Wali Kelas">
                <form method="POST" action="{{ route('report-cards.homeroom.update', $reportCard) }}" class="space-y-3">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="expected_updated_at" value="{{ $expectedTs }}" />

                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-[#111827]">Sakit</label>
                            <input type="number" name="sick_days" min="0" max="180" value="{{ old('sick_days', $reportCard->sick_days) }}" @disabled($reportCard->isLocked()) class="w-full rounded-lg border border-[#E2E8F0] px-2 py-1.5 text-xs disabled:bg-[#F1F5F9]" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-[#111827]">Izin</label>
                            <input type="number" name="excused_days" min="0" max="180" value="{{ old('excused_days', $reportCard->excused_days) }}" @disabled($reportCard->isLocked()) class="w-full rounded-lg border border-[#E2E8F0] px-2 py-1.5 text-xs disabled:bg-[#F1F5F9]" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-[#111827]">Tanpa Ket.</label>
                            <input type="number" name="unexcused_days" min="0" max="180" value="{{ old('unexcused_days', $reportCard->unexcused_days) }}" @disabled($reportCard->isLocked()) class="w-full rounded-lg border border-[#E2E8F0] px-2 py-1.5 text-xs disabled:bg-[#F1F5F9]" />
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-[#111827]">Predikat Sikap / Adab</label>
                        <select name="conduct_grade" @disabled($reportCard->isLocked()) class="w-full rounded-lg border border-[#E2E8F0] px-2.5 py-2 text-xs disabled:bg-[#F1F5F9]">
                            <option value="">Pilih predikat sikap...</option>
                            @foreach ($conductGrades as $gKey => $gLabel)
                                <option value="{{ $gKey }}" @selected(old('conduct_grade', $reportCard->conduct_grade) === $gKey)>{{ $gLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-[#111827]">Catatan Sikap / Kepribadian</label>
                        <textarea name="conduct_notes" rows="2" @disabled($reportCard->isLocked()) class="w-full rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-xs disabled:bg-[#F1F5F9]">{{ old('conduct_notes', $reportCard->conduct_notes) }}</textarea>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-[#111827]">Catatan Wali Kelas</label>
                        <textarea name="homeroom_notes" rows="3" @disabled($reportCard->isLocked()) class="w-full rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-xs disabled:bg-[#F1F5F9]">{{ old('homeroom_notes', $reportCard->homeroom_notes) }}</textarea>
                    </div>

                    @if (! $reportCard->isLocked())
                        @can('verify', $reportCard)
                            <x-ui.button type="submit" size="sm" variant="secondary" class="w-full justify-center">Simpan Rekap Wali Kelas</x-ui.button>
                        @endcan
                    @endif
                </form>
            </x-ui.card>

            <x-ui.card title="Kontrol Alur Pengesahan">
                <div class="space-y-2 text-xs text-[#64748B]">
                    <p>Verifikasi Wali Kelas: <strong>{{ $reportCard->verifier?->name ?? 'Belum' }}</strong></p>
                    <p>Persetujuan Pimpinan: <strong>{{ $reportCard->approver?->name ?? 'Belum' }}</strong></p>
                    <p>Finalisasi: <strong>{{ $reportCard->finalizer?->name ?? 'Belum' }}</strong></p>
                    <p>Publikasi: <strong>{{ $reportCard->publisher?->name ?? 'Belum' }}</strong></p>
                </div>

                <div class="mt-4 flex flex-col gap-2">
                    @if ($reportCard->status === \App\Modules\RaporOnline\Models\ReportCard::STATUS_DRAFT)
                        @can('verify', $reportCard)
                            <form method="POST" action="{{ route('report-cards.verify', $reportCard) }}">
                                @csrf
                                <input type="hidden" name="expected_updated_at" value="{{ $expectedTs }}" />
                                <x-ui.button type="submit" class="w-full justify-center">1. Verifikasi Wali Kelas</x-ui.button>
                            </form>
                        @endcan
                    @endif

                    @if ($reportCard->status === \App\Modules\RaporOnline\Models\ReportCard::STATUS_VERIFIED)
                        @can('approve', $reportCard)
                            <form method="POST" action="{{ route('report-cards.approve', $reportCard) }}">
                                @csrf
                                <input type="hidden" name="expected_updated_at" value="{{ $expectedTs }}" />
                                <x-ui.button type="submit" class="w-full justify-center">2. Setujui Pimpinan</x-ui.button>
                            </form>
                        @endcan
                    @endif

                    @if ($reportCard->status === \App\Modules\RaporOnline\Models\ReportCard::STATUS_APPROVED)
                        @can('finalize', $reportCard)
                            <form method="POST" action="{{ route('report-cards.finalize', $reportCard) }}">
                                @csrf
                                <input type="hidden" name="expected_updated_at" value="{{ $expectedTs }}" />
                                <x-ui.button type="submit" class="w-full justify-center">3. Finalisasi &amp; Kunci Rapor</x-ui.button>
                            </form>
                        @endcan
                    @endif

                    @if ($reportCard->status === \App\Modules\RaporOnline\Models\ReportCard::STATUS_FINALIZED)
                        @can('publish', $reportCard)
                            <form method="POST" action="{{ route('report-cards.publish', $reportCard) }}">
                                @csrf
                                <input type="hidden" name="expected_updated_at" value="{{ $expectedTs }}" />
                                <x-ui.button type="submit" class="w-full justify-center">4. Publikasikan ke Wali Santri</x-ui.button>
                            </form>
                        @endcan
                    @endif

                    @if (in_array($reportCard->status, [\App\Modules\RaporOnline\Models\ReportCard::STATUS_VERIFIED, \App\Modules\RaporOnline\Models\ReportCard::STATUS_APPROVED], true))
                        @can('returnToDraft', $reportCard)
                            <form method="POST" action="{{ route('report-cards.return-draft', $reportCard) }}">
                                @csrf
                                <input type="hidden" name="expected_updated_at" value="{{ $expectedTs }}" />
                                <x-ui.button type="submit" variant="secondary" class="w-full justify-center">Kembalikan ke Draft Nilai</x-ui.button>
                            </form>
                        @endcan
                    @endif
                </div>
            </x-ui.card>
        </div>
    </div>
</x-layouts.app>

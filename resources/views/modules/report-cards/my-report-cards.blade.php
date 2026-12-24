<x-layouts.app title="Rapor Saya" :breadcrumbs="[['label' => 'Rapor Online'], ['label' => 'Rapor Saya']]">
    <div>
        <h1 class="text-xl font-bold text-[#111827]">Portal Rapor Santri &amp; Wali Santri</h1>
        <p class="text-sm text-[#64748B]">Menampilkan rapor semester yang telah disahkan dan resmi dipublikasikan.</p>
    </div>

    @if ($students->isEmpty())
        <x-ui.empty-state
            title="Belum Ada Data Santri Tertaut"
            description="Akun Anda belum terhubung ke data santri. Hubungi Admin Akademik atau Tata Usaha Pondok."
        />
    @else
        @if ($students->count() > 1)
            <div class="flex flex-wrap gap-2">
                @foreach ($students as $student)
                    @php
                        $isActive = $activeStudent && $activeStudent->id === $student->id;
                    @endphp
                    <a
                        href="{{ route('report-cards.my', ['student' => $student->public_id]) }}"
                        class="rounded-xl border px-3.5 py-2 text-xs font-semibold transition {{ $isActive ? 'border-pondok-900 bg-pondok-900 text-white' : 'border-[#E2E8F0] bg-white text-pondok-900 hover:bg-[#F8FAFC]' }}"
                    >
                        {{ $student->full_name }} ({{ $student->educationUnit?->code ?? 'Santri' }})
                    </a>
                @endforeach
            </div>
        @endif

        @if ($activeStudent)
            <x-ui.card>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-pondok-900">{{ $activeStudent->full_name }}</h2>
                        <p class="text-xs text-[#64748B]">
                            NIS: <span class="font-mono">{{ $activeStudent->nis }}</span> &bull;
                            Unit Utama: <strong>{{ $activeStudent->educationUnit?->name ?? '-' }}</strong>
                        </p>
                    </div>
                </div>
            </x-ui.card>
        @endif

        @forelse ($publishedCards as $card)
            <x-ui.card>
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-[#E2E8F0] pb-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-base font-bold text-[#111827]">
                                {{ $card->educationUnit?->name }} &bull; {{ $card->classroom?->name }}
                            </h3>
                            <x-ui.badge tone="success">Terpublikasi</x-ui.badge>
                            @if ($card->revision_number > 0)
                                <x-ui.badge tone="warning">Revisi #{{ $card->revision_number }}</x-ui.badge>
                            @endif
                        </div>
                        <p class="mt-1 text-xs text-[#64748B]">
                            {{ $card->academicYear?->name }} &bull; {{ $card->semester?->name }}
                            @if ($card->document_number)
                                &bull; No: <span class="font-mono">{{ $card->document_number }}</span>
                            @endif
                        </p>
                    </div>

                    @can('exportPdf', $card)
                    <a href="{{ route('report-cards.pdf', $card) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-lg bg-pondok-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#064735]">
                        <x-icon name="download" class="h-4 w-4" />
                        Unduh PDF Rapor
                    </a>
                    @endcan
                </div>

                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full divide-y divide-[#E2E8F0] text-sm">
                        <thead class="bg-[#F8FAFC] text-left text-xs font-semibold uppercase text-[#64748B]">
                            <tr>
                                <th class="px-3 py-2">Mata Pelajaran</th>
                                <th class="px-3 py-2 text-center">Nilai Akhir</th>
                                <th class="px-3 py-2 text-center">Predikat</th>
                                <th class="px-3 py-2">Catatan Capaian</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2E8F0] bg-white">
                            @foreach ($card->subjectScores as $ss)
                                <tr>
                                    <td class="px-3 py-2 font-medium text-[#111827]">{{ $ss->subject?->name }}</td>
                                    <td class="px-3 py-2 text-center font-bold text-pondok-900">{{ $ss->final_score !== null ? number_format((float) $ss->final_score, 2) : '-' }}</td>
                                    <td class="px-3 py-2 text-center"><x-ui.badge tone="info">{{ $ss->predicate_letter ?? '-' }}</x-ui.badge></td>
                                    <td class="px-3 py-2 text-xs text-[#64748B]">{{ $ss->competency_notes ?: ($ss->predicate_description ?? '-') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-[#F8FAFC] text-xs font-bold text-pondok-900">
                            <tr>
                                <td class="px-3 py-2">Rata-rata Nilai Akhir</td>
                                <td class="px-3 py-2 text-center">{{ $card->final_average !== null ? number_format((float) $card->final_average, 2) : '-' }}</td>
                                <td colspan="2" class="px-3 py-2 text-right font-normal text-[#64748B]">
                                    Absensi: Sakit {{ $card->sick_days }} &bull; Izin {{ $card->excused_days }} &bull; Alpa {{ $card->unexcused_days }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                @if ($card->homeroom_notes)
                    <div class="mt-3 rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] p-3 text-xs text-[#111827]">
                        <strong class="text-pondok-900">Catatan Wali Kelas:</strong> {{ $card->homeroom_notes }}
                    </div>
                @endif
            </x-ui.card>
        @empty
            <x-ui.empty-state
                title="Belum Ada Rapor Terpublikasi"
                description="Rapor santri akan muncul di portal ini setelah disahkan pimpinan dan resmi dipublikasikan."
            />
        @endforelse
    @endif
</x-layouts.app>

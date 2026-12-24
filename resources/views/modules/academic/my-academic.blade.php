<x-layouts.app title="Akademik Saya" :breadcrumbs="[['label' => 'Akademik'], ['label' => 'Akademik Saya']]">
    <div>
        <h1 class="text-xl font-bold text-[#111827]">Informasi Akademik Santri</h1>
        <p class="text-sm text-[#64748B]">
            Penempatan kelas aktif, wali kelas, jadwal pelajaran mingguan, serta riwayat rombel santri.
            @if ($activeSemester)
                &bull; Semester Aktif: <span class="font-semibold text-pondok-900">{{ $activeSemester->name }}</span>
            @endif
        </p>
    </div>

    @if ($students->isEmpty())
        <x-ui.card>
            <x-ui.empty-state icon="graduation-cap" title="Belum ada santri tertaut" description="Akun Anda belum terhubung dengan data santri aktif pada sistem." />
        </x-ui.card>
    @else
        <div class="space-y-6">
            @foreach ($students as $student)
                @php
                    $activeEnrollments = $student->enrollments->where('status', \App\Modules\ManajemenAkademik\Models\StudentEnrollment::STATUS_ACTIVE);
                    $historyEnrollments = $student->enrollments->where('status', '!=', \App\Modules\ManajemenAkademik\Models\StudentEnrollment::STATUS_ACTIVE);
                @endphp

                <x-ui.card :title="$student->full_name" :subtitle="'NIS: ' . $student->nis . ' • Unit Utama: ' . ($student->educationUnit?->name ?? '-')">
                    <div class="space-y-5">
                        <div>
                            <h3 class="mb-2 text-xs font-semibold uppercase tracking-wide text-[#64748B]">Kelas Aktif Saat Ini</h3>
                            @if ($activeEnrollments->isEmpty())
                                <p class="text-sm text-[#64748B]">Belum ditempatkan pada kelas aktif.</p>
                            @else
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                    @foreach ($activeEnrollments as $enrollment)
                                        @php
                                            $slots = $schedulesByClassroom->get($enrollment->classroom_id, collect());
                                        @endphp
                                        <div class="rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] p-4 space-y-3">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div>
                                                    <div class="flex items-center gap-2">
                                                        <x-ui.badge variant="info">{{ $enrollment->educationUnit?->code }}</x-ui.badge>
                                                        <span class="font-bold text-pondok-900">{{ $enrollment->classroom?->name }}</span>
                                                    </div>
                                                    <p class="mt-1 text-xs text-[#64748B]">
                                                        {{ $enrollment->academicYear?->name }}
                                                        &bull; Wali Kelas: {{ $enrollment->classroom?->homeroomTeacher?->staffMember?->full_name ?? 'Belum ditetapkan' }}
                                                    </p>
                                                </div>
                                                @if (Route::has('academic.schedules.pdf') && auth()->user()->can('portal.schedules.export') && auth()->user()->can('portal.schedules.view'))
                                                    <a href="{{ route('academic.schedules.pdf', ['classroom_id' => $enrollment->classroom_id]) }}" class="text-sm font-medium text-emerald-700 hover:underline">
                                                        Unduh PDF
                                                    </a>
                                                @endif
                                            </div>

                                            @if ($slots->isNotEmpty())
                                                <div class="border-t border-[#E2E8F0] pt-2">
                                                    <p class="mb-1.5 text-xs font-semibold text-[#111827]">Jadwal Mingguan</p>
                                                    <div class="space-y-1">
                                                        @foreach ($slots as $slot)
                                                            <div class="flex items-center justify-between text-xs text-[#475569]">
                                                                <span>
                                                                    <strong class="text-pondok-900">{{ $slot->day_label }}</strong>
                                                                    {{ $slot->start_time }}–{{ $slot->end_time }}
                                                                    &bull; {{ $slot->subject?->name }}
                                                                </span>
                                                                <span class="text-[#64748B]">{{ $slot->teacher?->staffMember?->full_name }}</span>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @else
                                                <p class="text-xs italic text-[#64748B]">Jadwal pelajaran semester aktif belum tersedia.</p>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        @if ($historyEnrollments->isNotEmpty())
                            <div class="border-t border-[#E2E8F0] pt-4">
                                <h3 class="mb-2 text-xs font-semibold uppercase tracking-wide text-[#64748B]">Riwayat Kelas Sebelumnya</h3>
                                <div class="space-y-1.5">
                                    @foreach ($historyEnrollments as $hist)
                                        <div class="flex flex-wrap items-center justify-between gap-2 rounded border border-[#E2E8F0] px-3 py-2 text-xs">
                                            <div>
                                                <span class="font-semibold text-[#111827]">{{ $hist->classroom?->name }}</span>
                                                <span class="text-[#64748B]">({{ $hist->educationUnit?->code }} &bull; {{ $hist->academicYear?->name }})</span>
                                            </div>
                                            <div class="flex items-center gap-2">
                                                <span class="text-[#64748B]">{{ $hist->started_at?->format('d M Y') }} – {{ $hist->ended_at?->format('d M Y') ?? '-' }}</span>
                                                <x-ui.badge variant="neutral">{{ \App\Modules\ManajemenAkademik\Models\StudentEnrollment::STATUS_LABELS[$hist->status] ?? $hist->status }}</x-ui.badge>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </x-ui.card>
            @endforeach
        </div>
    @endif
</x-layouts.app>

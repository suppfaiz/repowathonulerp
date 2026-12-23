@php
    $academicHistory = $student->enrollments()
        ->with(['academicYear', 'educationUnit', 'classroom.homeroomTeacher.staffMember'])
        ->orderByRaw("CASE WHEN status = 'aktif' THEN 0 ELSE 1 END")
        ->orderByDesc('started_at')
        ->orderByDesc('id')
        ->get();
@endphp
<x-ui.card title="Riwayat Kelas Akademik" class="student-panel">
    @if ($academicHistory->isEmpty())
        <p class="text-xs text-[#64748B]">Santri belum memiliki riwayat penempatan kelas.</p>
    @else
        <div class="space-y-2">
            @foreach ($academicHistory as $history)
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-[#E2E8F0] px-3 py-2 text-xs">
                    <div>
                        <div class="flex items-center gap-2">
                            <x-ui.badge variant="info">{{ $history->educationUnit?->code }}</x-ui.badge>
                            <span class="font-semibold text-[#111827]">{{ $history->classroom?->name }}</span>
                            <span class="text-[#64748B]">({{ $history->academicYear?->name }})</span>
                        </div>
                        <div class="mt-0.5 text-[#64748B]">
                            Wali Kelas: {{ $history->classroom?->homeroomTeacher?->staffMember?->full_name ?? '-' }}
                            &bull; {{ $history->started_at?->format('d M Y') }} s/d {{ $history->ended_at?->format('d M Y') ?? 'Sekarang' }}
                        </div>
                    </div>
                    <x-ui.badge :variant="$history->status === 'aktif' ? 'success' : ($history->status === 'lulus' ? 'primary' : 'neutral')">
                        {{ \App\Modules\ManajemenAkademik\Models\StudentEnrollment::STATUS_LABELS[$history->status] ?? $history->status }}
                    </x-ui.badge>
                </div>
            @endforeach
        </div>
    @endif
</x-ui.card>


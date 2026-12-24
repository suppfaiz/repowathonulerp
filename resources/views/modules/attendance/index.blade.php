<x-layouts.app title="Absensi Santri">
    <div class="space-y-6">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Absensi Harian & Sesi Santri</h1>
            <p class="text-sm text-slate-600">Catat kehadiran santri berdasarkan tanggal, sesi, dan lingkup kelas/asrama tanpa duplikasi catatan.</p>
        </div>

        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        <form method="GET" action="{{ route('attendance.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 rounded-2xl border border-slate-200 bg-white p-4">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Tanggal</label>
                <input type="date" name="date" value="{{ $selectedDate }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Sesi</label>
                <select name="session_type" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($sessionTypes as $type)
                        <option value="{{ $type }}" @selected($sessionType === $type)>{{ ucfirst($type) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Lingkup (Kelas / Asrama / Pondok)</label>
                <input type="text" name="scope_key" value="{{ $scopeKey }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full rounded-xl bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-900">
                    Muat Lembar Absensi
                </button>
            </div>
        </form>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            @foreach ($statuses as $st)
                <div class="rounded-2xl border border-slate-200 bg-white p-4">
                    <div class="text-xs font-medium uppercase text-slate-500">{{ ucfirst($st) }}</div>
                    <div class="mt-1 text-xl font-bold text-slate-900">{{ (int) ($summary[$st] ?? 0) }}</div>
                </div>
            @endforeach
        </div>

        <form method="POST" action="{{ route('attendance.store') }}" class="rounded-2xl border border-slate-200 bg-white p-5 space-y-4">
            @csrf
            <input type="hidden" name="attendance_date" value="{{ $selectedDate }}">
            <input type="hidden" name="session_type" value="{{ $sessionType }}">
            <input type="hidden" name="scope_key" value="{{ $scopeKey }}">

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5">Santri</th>
                            <th class="px-4 py-2.5">Status Kehadiran</th>
                            <th class="px-4 py-2.5">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($students as $index => $student)
                            @php
                                $existing = $existingByStudent->get($student->id);
                                $currentStatus = $existing?->status ?? 'hadir';
                            @endphp
                            <tr>
                                <td class="px-4 py-2.5">
                                    <input type="hidden" name="records[{{ $index }}][student_id]" value="{{ $student->id }}">
                                    <div class="font-medium text-slate-900">{{ $student->full_name }}</div>
                                    <div class="text-xs text-slate-500">NIS {{ $student->nis }} &middot; {{ $student->educationUnit?->name ?? '-' }}</div>
                                </td>
                                <td class="px-4 py-2.5">
                                    <select name="records[{{ $index }}][status]" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                                        @foreach ($statuses as $st)
                                            <option value="{{ $st }}" @selected($currentStatus === $st)>{{ ucfirst($st) }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="px-4 py-2.5">
                                    <input type="text" name="records[{{ $index }}][notes]" value="{{ $existing?->notes }}"
                                        placeholder="Catatan opsional..." class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="flex items-center justify-between pt-2">
                <div>{{ $students->links() }}</div>
                @can('manage', \App\Modules\AbsensiPerizinan\Models\StudentAttendance::class)
                    @if ($students->isNotEmpty())
                        <button type="submit" class="rounded-xl bg-pondok-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#064735]">
                            Simpan Absensi Sesi Ini
                        </button>
                    @endif
                @endcan
            </div>
        </form>
    </div>
</x-layouts.app>

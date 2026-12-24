<x-layouts.app title="Laporan & Analitik Operasional">
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-bold text-slate-900">Laporan & Analitik Lintas Modul</h1>
                <p class="text-sm text-slate-600">Ringkasan keuangan, okupansi asrama, absensi, perizinan terlambat, dan progres tahfidz pesantren.</p>
            </div>
            @can('reports.export')
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('reports.export-csv', request()->query()) }}"
                        class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50">
                        Ekspor CSV Aman
                    </a>
                    <a href="{{ route('reports.export-pdf', request()->query()) }}" target="_blank"
                        class="rounded-xl bg-pondok-900 px-4 py-2 text-xs font-semibold text-white hover:bg-[#064735]">
                        Unduh Ringkasan PDF
                    </a>
                </div>
            @endcan
        </div>

        <form method="GET" action="{{ route('reports.index') }}" class="grid grid-cols-1 md:grid-cols-5 gap-3 rounded-2xl border border-slate-200 bg-white p-4">
            <input type="date" name="date_from" value="{{ $summary['filters']['date_from'] }}" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
            <input type="date" name="date_to" value="{{ $summary['filters']['date_to'] }}" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
            <select name="education_unit_id" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Unit Pendidikan</option>
                @foreach ($educationUnits as $unit)
                    <option value="{{ $unit->id }}" @selected((int) $summary['filters']['education_unit_id'] === $unit->id)>{{ $unit->name }}</option>
                @endforeach
            </select>
            <select name="dormitory_building_id" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Gedung Asrama</option>
                @foreach ($dormitoryBuildings as $building)
                    <option value="{{ $building->id }}" @selected((int) $summary['filters']['dormitory_building_id'] === $building->id)>{{ $building->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-xl bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-900">
                Terapkan Filter
            </button>
        </form>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                <div class="text-xs font-medium text-slate-500">Pemasukan Periode</div>
                <div class="mt-1 text-xl font-bold text-emerald-700">Rp {{ number_format($summary['finance']['collected_amount'], 0, ',', '.') }}</div>
                <div class="text-xs text-slate-500 mt-1">Piutang: Rp {{ number_format($summary['finance']['receivables_amount'], 0, ',', '.') }} ({{ $summary['finance']['overdue_count'] }} jatuh tempo)</div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                <div class="text-xs font-medium text-slate-500">Okupansi Asrama</div>
                <div class="mt-1 text-xl font-bold text-pondok-900">{{ $summary['dormitory']['occupancy_rate'] }}%</div>
                <div class="text-xs text-slate-500 mt-1">{{ $summary['dormitory']['occupied_beds'] }} / {{ $summary['dormitory']['total_capacity'] }} tempat tidur terisi</div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                <div class="text-xs font-medium text-slate-500">Absensi & Perizinan</div>
                <div class="mt-1 text-xl font-bold text-slate-900">{{ $summary['attendance']['hadir'] }} Hadir</div>
                <div class="text-xs text-slate-500 mt-1">Sakit {{ $summary['attendance']['sakit'] }} &middot; Izin {{ $summary['attendance']['izin'] }} &middot; Alpa {{ $summary['attendance']['alpa'] }} &middot; Izin Terlambat {{ $summary['permissions']['late_returns'] }}</div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                <div class="text-xs font-medium text-slate-500">Tahfidz & Keagamaan</div>
                <div class="mt-1 text-xl font-bold text-emerald-700">{{ $summary['tahfidz']['ziyadah'] + $summary['tahfidz']['murojaah'] }} Setoran</div>
                <div class="text-xs text-slate-500 mt-1">Ziyadah {{ $summary['tahfidz']['ziyadah'] }} &middot; Murojaah {{ $summary['tahfidz']['murojaah'] }} &middot; {{ $summary['tahfidz']['activities'] }} Kegiatan</div>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="mb-3 text-base font-bold text-slate-900">Rincian Okupansi per Gedung Asrama</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5">Gedung Asrama</th>
                            <th class="px-4 py-2.5">Kebijakan Gender</th>
                            <th class="px-4 py-2.5 text-right">Terisi</th>
                            <th class="px-4 py-2.5 text-right">Kapasitas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($summary['dormitory']['buildings'] as $b)
                            <tr>
                                <td class="px-4 py-2.5 font-medium text-slate-900">{{ $b['name'] }}</td>
                                <td class="px-4 py-2.5">{{ ucfirst($b['gender_policy']) }}</td>
                                <td class="px-4 py-2.5 text-right">{{ $b['occupied'] }}</td>
                                <td class="px-4 py-2.5 text-right">{{ $b['capacity'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-6 text-center text-slate-500">Belum ada gedung asrama terdaftar.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts.app>

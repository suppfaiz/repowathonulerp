<x-layouts.app title="Tahfidz & Kegiatan Keagamaan">
    <div class="space-y-6">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Tahfidz Al-Qur'an & Kegiatan Keagamaan</h1>
            <p class="text-sm text-slate-600">Catat setoran hafalan Ziyadah/Murojaah, evaluasi tajwid/kelancaran, dan agenda keagamaan pesantren.</p>
        </div>

        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            @can('create', \App\Modules\TahfidzKeagamaan\Models\TahfidzRecord::class)
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h2 class="text-sm font-bold text-slate-900">1. Input Setoran Tahfidz (Ziyadah / Murojaah)</h2>
                    <form method="POST" action="{{ route('tahfidz.records.store') }}" class="mt-3 space-y-3">
                        @csrf
                        <select name="student_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            <option value="">Pilih Santri...</option>
                            @foreach ($activeStudents as $student)
                                <option value="{{ $student->id }}">{{ $student->nis }} — {{ $student->full_name }}</option>
                            @endforeach
                        </select>
                        <div class="grid grid-cols-3 gap-2">
                            <input type="date" name="record_date" value="{{ now()->toDateString() }}" required class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            <select name="record_type" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                @foreach ($recordTypes as $type)
                                    <option value="{{ $type }}">{{ ucfirst($type) }}</option>
                                @endforeach
                            </select>
                            <input type="number" name="juz_number" min="1" max="30" placeholder="Juz (1-30)" required class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div class="grid grid-cols-3 gap-2">
                            <input type="text" name="surah_name" placeholder="Nama Surah (An-Naba)" required class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            <input type="number" name="ayah_start" min="1" placeholder="Ayat Awal" required class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            <input type="number" name="ayah_end" min="1" placeholder="Ayat Akhir" required class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <select name="quality_grade" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            @foreach ($qualityGrades as $grade)
                                <option value="{{ $grade }}">{{ ucwords(str_replace('_', ' ', $grade)) }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="notes" placeholder="Catatan tajwid / kelancaran..." class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        <button type="submit" class="w-full rounded-xl bg-pondok-900 px-4 py-2 text-sm font-semibold text-white hover:bg-[#064735]">
                            Simpan Setoran Tahfidz
                        </button>
                    </form>
                </div>
            @endcan

            @can('create', \App\Modules\TahfidzKeagamaan\Models\ReligiousActivity::class)
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h2 class="text-sm font-bold text-slate-900">2. Catat Kegiatan Keagamaan Pondok</h2>
                    <form method="POST" action="{{ route('tahfidz.activities.store') }}" class="mt-3 space-y-3">
                        @csrf
                        <input type="text" name="title" placeholder="Judul Kegiatan (Kajian Kitab Ta'lim Muta'allim)" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        <div class="grid grid-cols-2 gap-2">
                            <select name="activity_type" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                @foreach ($activityTypes as $type)
                                    <option value="{{ $type }}">{{ ucwords(str_replace('_', ' ', $type)) }}</option>
                                @endforeach
                            </select>
                            <input type="date" name="activity_date" value="{{ now()->toDateString() }}" required class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="text" name="location" placeholder="Lokasi (Masjid Pondok)" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            <input type="number" name="participant_count" min="0" value="0" placeholder="Jumlah Peserta" required class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <select name="education_unit_id" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                <option value="">Semua Unit Pendidikan</option>
                                @foreach ($educationUnits as $unit)
                                    <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                                @endforeach
                            </select>
                            <select name="dormitory_building_id" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                <option value="">Semua Gedung Asrama</option>
                                @foreach ($dormitoryBuildings as $building)
                                    <option value="{{ $building->id }}">{{ $building->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <input type="text" name="summary" placeholder="Ringkasan pelaksanaan kegiatan..." class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        <button type="submit" class="w-full rounded-xl bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">
                            Simpan Kegiatan Keagamaan
                        </button>
                    </form>
                </div>
            @endcan
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-bold text-slate-900">Riwayat Setoran Hafalan Santri</h2>
                <form method="GET" action="{{ route('tahfidz.index') }}" class="flex items-center gap-2">
                    <select name="record_type" class="rounded-xl border border-slate-300 px-3 py-1.5 text-sm">
                        <option value="">Semua Jenis Setoran</option>
                        <option value="ziyadah" @selected($selectedRecordType === 'ziyadah')>Ziyadah</option>
                        <option value="murojaah" @selected($selectedRecordType === 'murojaah')>Murojaah</option>
                    </select>
                    <button type="submit" class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-semibold">Filter</button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5">Tanggal</th>
                            <th class="px-4 py-2.5">Santri</th>
                            <th class="px-4 py-2.5">Jenis</th>
                            <th class="px-4 py-2.5">Juz & Surah</th>
                            <th class="px-4 py-2.5">Mutu</th>
                            <th class="px-4 py-2.5">Pembimbing</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($records as $record)
                            <tr>
                                <td class="px-4 py-2.5 text-slate-600">{{ $record->record_date?->format('d M Y') }}</td>
                                <td class="px-4 py-2.5 font-medium text-slate-900">{{ $record->student?->full_name }}</td>
                                <td class="px-4 py-2.5">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $record->record_type === 'ziyadah' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800' }}">
                                        {{ ucfirst($record->record_type) }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-slate-800">Juz {{ $record->juz_number }} &middot; {{ $record->surah_name }} ({{ $record->ayah_start }}–{{ $record->ayah_end }})</td>
                                <td class="px-4 py-2.5 font-semibold text-emerald-700">{{ $record->qualityLabel() }}</td>
                                <td class="px-4 py-2.5 text-slate-600">{{ $record->mentor?->name ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada setoran tahfidz tercatat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $records->links() }}</div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 space-y-3">
            <h2 class="text-base font-bold text-slate-900">Agenda &amp; Kegiatan Keagamaan Terbaru</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5">Tanggal</th>
                            <th class="px-4 py-2.5">Kegiatan</th>
                            <th class="px-4 py-2.5">Jenis</th>
                            <th class="px-4 py-2.5">Lokasi / Lingkup</th>
                            <th class="px-4 py-2.5 text-right">Peserta</th>
                            <th class="px-4 py-2.5">Pencatat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($activities as $activity)
                            <tr>
                                <td class="px-4 py-2.5 text-slate-600 whitespace-nowrap">{{ $activity->activity_date?->format('d M Y') }}</td>
                                <td class="px-4 py-2.5">
                                    <div class="font-medium text-slate-900">{{ $activity->title }}</div>
                                    @if ($activity->summary)
                                        <div class="text-xs text-slate-500">{{ $activity->summary }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 text-slate-700">{{ ucwords(str_replace('_', ' ', $activity->activity_type)) }}</td>
                                <td class="px-4 py-2.5 text-slate-600">
                                    {{ $activity->location ?: '-' }}
                                    @if ($activity->educationUnit || $activity->dormitoryBuilding)
                                        <div class="text-xs text-slate-500">
                                            {{ $activity->educationUnit?->name ?? $activity->dormitoryBuilding?->name }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 text-right font-semibold text-slate-900">{{ number_format((int) $activity->participant_count) }}</td>
                                <td class="px-4 py-2.5 text-slate-600">{{ $activity->recorder?->name ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada kegiatan keagamaan tercatat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts.app>

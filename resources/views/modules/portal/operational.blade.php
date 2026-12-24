<x-layouts.app title="Layanan Santri">
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-bold text-slate-900">Portal Operasional Santri & Wali Santri</h1>
                <p class="text-sm text-slate-600">Pantau status tagihan & kuitansi PDF, kamar asrama aktif, perizinan, absensi, dan progres hafalan tahfidz.</p>
            </div>
            @if ($authorizedStudents->count() > 1)
                <form method="GET" action="{{ route('portal.operational.index') }}" class="flex items-center gap-2">
                    <label class="text-xs font-semibold text-slate-600">Pilih Santri / Anak:</label>
                    <select name="student" onchange="this.form.submit()" class="rounded-xl border border-slate-300 px-3 py-2 text-sm font-medium">
                        @foreach ($authorizedStudents as $child)
                            <option value="{{ $child->public_id }}" @selected($selectedStudent?->id === $child->id)>
                                {{ $child->full_name }} (NIS {{ $child->nis }})
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif
        </div>

        @if (! $selectedStudent)
            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-800">
                Akun ini belum tertaut ke data santri aktif. Silakan hubungi Administrator Pondok.
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div class="rounded-2xl border border-slate-200 bg-white p-4">
                    <div class="text-xs font-medium text-slate-500">Santri Aktif</div>
                    <div class="mt-1 text-base font-bold text-slate-900">{{ $selectedStudent->full_name }}</div>
                    <div class="text-xs text-slate-500">NIS {{ $selectedStudent->nis }} &middot; {{ $selectedStudent->educationUnit?->name ?? '-' }}</div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4">
                    <div class="text-xs font-medium text-slate-500">Asrama & Musyrif</div>
                    <div class="mt-1 text-base font-bold text-pondok-900">
                        {{ $activePlacement ? ($activePlacement->room?->building?->name.' / '.$activePlacement->room?->name) : ($selectedStudent->current_dormitory_label ?? 'Belum ditempatkan') }}
                    </div>
                    <div class="text-xs text-slate-500">Musyrif: {{ $activePlacement?->room?->musyrif?->full_name ?? '-' }}</div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4">
                    <div class="text-xs font-medium text-slate-500">Rekap Kehadiran</div>
                    <div class="mt-1 text-base font-bold text-emerald-700">{{ (int) ($attendanceSummary['hadir'] ?? 0) }} Hadir</div>
                    <div class="text-xs text-slate-500">Sakit {{ (int) ($attendanceSummary['sakit'] ?? 0) }} &middot; Izin {{ (int) ($attendanceSummary['izin'] ?? 0) }} &middot; Alpa {{ (int) ($attendanceSummary['alpa'] ?? 0) }}</div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 space-y-3">
                    <h2 class="text-base font-bold text-slate-900">Tagihan & Kuitansi Pembayaran</h2>
                    @forelse ($invoices as $invoice)
                        @include('modules.portal.invoice')
                    @empty
                        <p class="text-sm text-slate-500">Belum ada catatan tagihan keuangan.</p>
                    @endforelse
                </div>

                <div class="space-y-5">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 space-y-3">
                        <h2 class="text-base font-bold text-slate-900">Riwayat Perizinan Pulang / Keluar</h2>
                        @forelse ($permissions as $permission)
                            <div class="rounded-xl border border-slate-200 p-3 text-xs space-y-1">
                                <div class="flex items-center justify-between font-semibold text-slate-900">
                                    <span>{{ $permission->destination }}</span>
                                    <span>{{ $permission->statusLabel() }}</span>
                                </div>
                                <div class="text-slate-500">{{ $permission->departure_at?->format('d M Y H:i') }} s/d {{ $permission->expected_return_at?->format('d M Y H:i') }}</div>
                            </div>
                        @empty
                            <p class="text-sm text-slate-500">Belum ada pengajuan perizinan.</p>
                        @endforelse
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 space-y-3">
                        <h2 class="text-base font-bold text-slate-900">Progres Setoran Tahfidz</h2>
                        @forelse ($tahfidzRecords as $record)
                            <div class="rounded-xl border border-slate-200 p-3 text-xs flex items-center justify-between">
                                <div>
                                    <div class="font-semibold text-slate-900">{{ ucfirst($record->record_type) }} &middot; Juz {{ $record->juz_number }} {{ $record->surah_name }} ({{ $record->ayah_start }}–{{ $record->ayah_end }})</div>
                                    <div class="text-slate-500">{{ $record->record_date?->format('d M Y') }} &middot; Pembimbing: {{ $record->mentor?->name ?? '-' }}</div>
                                </div>
                                <span class="font-semibold text-emerald-700">{{ $record->qualityLabel() }}</span>
                            </div>
                        @empty
                            <p class="text-sm text-slate-500">Belum ada setoran tahfidz tercatat.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-layouts.app>

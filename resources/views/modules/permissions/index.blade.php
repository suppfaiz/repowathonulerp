<x-layouts.app title="Perizinan Pulang & Keluar Santri">
    <div class="space-y-6">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Perizinan Pulang & Keluar Pondok</h1>
            <p class="text-sm text-slate-600">Pantau pengajuan izin keluar/pulang santri beserta persetujuan pejabat berwenang dan keterlambatan kembali.</p>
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

        @can('create', \App\Modules\AbsensiPerizinan\Models\StudentPermission::class)
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="text-sm font-bold text-slate-900">Ajukan Izin Baru</h2>
                <form method="POST" action="{{ route('permissions.store') }}" class="mt-3 grid grid-cols-1 md:grid-cols-3 gap-3">
                    @csrf
                    <select name="student_id" required class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Pilih Santri...</option>
                        @foreach ($activeStudents as $student)
                            <option value="{{ $student->id }}">{{ $student->nis }} — {{ $student->full_name }}</option>
                        @endforeach
                    </select>
                    <select name="permission_type" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($permissionTypes as $type)
                            <option value="{{ $type }}">{{ ucwords(str_replace('_', ' ', $type)) }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="destination" required placeholder="Tujuan Izin" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <input type="text" name="pickup_person_name" placeholder="Nama Penjemput / Wali" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <input type="text" name="pickup_person_phone" placeholder="Kontak Penjemput" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <div class="grid grid-cols-2 gap-2">
                        <input type="datetime-local" name="departure_at" required value="{{ now()->format('Y-m-d\TH:i') }}" class="rounded-xl border border-slate-300 px-2.5 py-2 text-xs">
                        <input type="datetime-local" name="expected_return_at" required value="{{ now()->addDay()->format('Y-m-d\TH:i') }}" class="rounded-xl border border-slate-300 px-2.5 py-2 text-xs">
                    </div>
                    <div class="md:col-span-2">
                        <input type="text" name="reason" required placeholder="Alasan izin..." class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <button type="submit" class="rounded-xl bg-pondok-900 px-4 py-2 text-sm font-semibold text-white hover:bg-[#064735]">
                        Kirim Pengajuan Izin
                    </button>
                </form>
            </div>
        @endcan

        <div class="rounded-2xl border border-slate-200 bg-white p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-bold text-slate-900">Daftar Perizinan Santri</h2>
                <form method="GET" action="{{ route('permissions.index') }}" class="flex items-center gap-2">
                    <select name="status" class="rounded-xl border border-slate-300 px-3 py-1.5 text-sm">
                        <option value="">Semua Status</option>
                        <option value="pending" @selected($selectedStatus === 'pending')>Menunggu Persetujuan</option>
                        <option value="approved" @selected($selectedStatus === 'approved')>Disetujui (Keluar)</option>
                        <option value="rejected" @selected($selectedStatus === 'rejected')>Ditolak</option>
                        <option value="returned" @selected($selectedStatus === 'returned')>Sudah Kembali</option>
                    </select>
                    <button type="submit" class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-semibold">Filter</button>
                </form>
            </div>

            <div class="space-y-3">
                @forelse ($permissions as $permission)
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 rounded-xl border border-slate-200 p-4">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-bold text-slate-900">{{ $permission->permission_number }}</span>
                                <span class="text-sm font-semibold text-pondok-900">{{ $permission->student?->full_name }}</span>
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold
                                    {{ match ($permission->status) {
                                        'approved' => 'bg-emerald-50 text-emerald-700',
                                        'rejected' => 'bg-rose-50 text-rose-700',
                                        'returned' => $permission->is_late ? 'bg-amber-50 text-amber-800' : 'bg-emerald-50 text-emerald-700',
                                        default => 'bg-slate-100 text-slate-700',
                                    } }}">
                                    {{ $permission->statusLabel() }}
                                </span>
                            </div>
                            <div class="text-xs text-slate-600">
                                Tujuan: {{ $permission->destination }} &middot; Alasan: {{ $permission->reason }}
                            </div>
                            <div class="text-xs text-slate-500">
                                Keluar: {{ $permission->departure_at?->format('d M Y H:i') }} &middot; Rencana Kembali: {{ $permission->expected_return_at?->format('d M Y H:i') }}
                                @if ($permission->actual_returned_at)
                                    &middot; Kembali Aktual: {{ $permission->actual_returned_at->format('d M Y H:i') }}
                                @endif
                            </div>
                        </div>

                        @can('approve', $permission)
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($permission->status === 'pending')
                                    <form method="POST" action="{{ route('permissions.approve', $permission) }}">
                                        @csrf
                                        <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-800">
                                            Setujui
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('permissions.reject', $permission) }}">
                                        @csrf
                                        <button type="submit" class="rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-rose-700">
                                            Tolak
                                        </button>
                                    </form>
                                @elseif ($permission->status === 'approved')
                                    <form method="POST" action="{{ route('permissions.return', $permission) }}" class="flex items-center gap-2">
                                        @csrf
                                        <input type="datetime-local" name="actual_returned_at" value="{{ now()->format('Y-m-d\TH:i') }}" class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                        <button type="submit" class="rounded-lg bg-pondok-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#064735]">
                                            Catat Kembali
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endcan
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Belum ada pengajuan perizinan santri.</p>
                @endforelse
            </div>

            <div>{{ $permissions->links() }}</div>
        </div>
    </div>
</x-layouts.app>

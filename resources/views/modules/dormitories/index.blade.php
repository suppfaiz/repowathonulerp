<x-layouts.app title="Manajemen Asrama Santri">
    <div class="space-y-6">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Manajemen Asrama Santri</h1>
            <p class="text-sm text-slate-600">Kelola gedung asrama terpisah Putra/Putri, kapasitas kamar, musyrif pembina, dan riwayat penempatan santri.</p>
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

        @can('create', \App\Modules\ManajemenAsrama\Models\DormitoryPlacement::class)
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h2 class="text-sm font-bold text-slate-900">1. Tambah Gedung Asrama</h2>
                    <form method="POST" action="{{ route('dormitories.buildings.store') }}" class="mt-3 space-y-3">
                        @csrf
                        <div class="grid grid-cols-2 gap-2">
                            <input type="text" name="code" placeholder="Kode (GD-PA)" required class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            <select name="gender_policy" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                <option value="putra">Asrama Putra (L)</option>
                                <option value="putri">Asrama Putri (P)</option>
                            </select>
                        </div>
                        <input type="text" name="name" placeholder="Nama Gedung (Asrama Umar)" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        <select name="supervisor_staff_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            <option value="">Penanggung Jawab Gedung (Opsional)</option>
                            @foreach ($staffMembers as $staff)
                                <option value="{{ $staff->id }}">{{ $staff->full_name }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="w-full rounded-xl bg-pondok-900 px-4 py-2 text-sm font-semibold text-white hover:bg-[#064735]">
                            Simpan Gedung
                        </button>
                    </form>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h2 class="text-sm font-bold text-slate-900">2. Tambah Kamar Asrama</h2>
                    <form method="POST" action="{{ route('dormitories.rooms.store') }}" class="mt-3 space-y-3">
                        @csrf
                        <select name="dormitory_building_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            <option value="">Pilih Gedung...</option>
                            @foreach ($buildings as $building)
                                <option value="{{ $building->id }}">{{ $building->name }} ({{ ucfirst($building->gender_policy) }})</option>
                            @endforeach
                        </select>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="text" name="code" placeholder="Kode (KM-U01)" required class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            <input type="number" name="capacity" min="1" placeholder="Kapasitas" required class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <input type="text" name="name" placeholder="Nama Kamar (Umar-01)" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        <select name="musyrif_staff_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            <option value="">Musyrif Pembina (Opsional)</option>
                            @foreach ($staffMembers as $staff)
                                <option value="{{ $staff->id }}">{{ $staff->full_name }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="w-full rounded-xl bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-900">
                            Simpan Kamar
                        </button>
                    </form>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h2 class="text-sm font-bold text-slate-900">3. Penempatan / Pindah Kamar Santri</h2>
                    <form method="POST" action="{{ route('dormitories.placements.store') }}" class="mt-3 space-y-3">
                        @csrf
                        <select name="student_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            <option value="">Pilih Santri Aktif...</option>
                            @foreach ($activeStudents as $student)
                                <option value="{{ $student->id }}">{{ $student->nis }} — {{ $student->full_name }} ({{ $student->gender }})</option>
                            @endforeach
                        </select>
                        <select name="dormitory_room_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            <option value="">Pilih Kamar Tujuan...</option>
                            @foreach ($rooms as $room)
                                <option value="{{ $room->id }}">
                                    {{ $room->building?->name }} / {{ $room->name }} ({{ ucfirst($room->building?->gender_policy) }}, {{ $room->active_placements_count }}/{{ $room->capacity }})
                                </option>
                            @endforeach
                        </select>
                        <input type="date" name="started_at" value="{{ now()->toDateString() }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        <input type="text" name="notes" placeholder="Catatan penempatan/perpindahan..." class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        <button type="submit" class="w-full rounded-xl bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">
                            Simpan Penempatan Kamar
                        </button>
                    </form>
                </div>
            </div>
        @endcan

        <div class="rounded-2xl border border-slate-200 bg-white p-5 space-y-4">
            <h2 class="text-base font-bold text-slate-900">Daftar Gedung Asrama</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @forelse ($buildings as $building)
                    <div x-data="{ editing: false }" class="rounded-xl border border-slate-200 p-4">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <span class="text-sm font-bold text-slate-900">{{ $building->code }} &mdash; {{ $building->name }}</span>
                                <div class="text-xs text-slate-500 mt-0.5">
                                    Asrama {{ ucfirst($building->gender_policy) }} &middot; {{ $building->rooms_count }} Kamar &middot; Pembina: {{ $building->supervisor?->full_name ?? '-' }}
                                </div>
                            </div>
                            @can('update', $building)
                                <button type="button" @click="editing = !editing" class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                    <span x-show="!editing">Ubah</span>
                                    <span x-show="editing" x-cloak>Batal</span>
                                </button>
                            @endcan
                        </div>
                        @can('update', $building)
                            <form x-show="editing" x-cloak method="POST" action="{{ route('dormitories.buildings.update', $building) }}" class="mt-3 grid grid-cols-2 gap-2 border-t pt-3">
                                @csrf
                                @method('PUT')
                                <input type="text" name="code" value="{{ $building->code }}" required class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                <select name="gender_policy" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                    <option value="putra" @selected($building->gender_policy === 'putra')>Putra</option>
                                    <option value="putri" @selected($building->gender_policy === 'putri')>Putri</option>
                                </select>
                                <input type="text" name="name" value="{{ $building->name }}" required class="col-span-2 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                <select name="supervisor_staff_id" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                    <option value="">Tanpa Pembina</option>
                                    @foreach ($staffMembers as $staff)
                                        <option value="{{ $staff->id }}" @selected($building->supervisor_staff_id === $staff->id)>{{ $staff->full_name }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="rounded-lg bg-pondok-900 px-3 py-1.5 text-xs font-semibold text-white">Simpan Gedung</button>
                            </form>
                        @endcan
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Belum ada gedung asrama terdaftar.</p>
                @endforelse
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="mb-3 text-base font-bold text-slate-900">Daftar Kamar & Okupansi Asrama</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                @forelse ($rooms as $room)
                    <div x-data="{ editing: false }" class="rounded-xl border border-slate-200 p-4">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-bold text-slate-900">{{ $room->name }}</span>
                            <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $room->building?->gender_policy === 'putra' ? 'bg-emerald-50 text-emerald-700' : 'bg-pink-50 text-pink-700' }}">
                                {{ ucfirst($room->building?->gender_policy ?? '-') }}
                            </span>
                        </div>
                        <div class="text-xs text-slate-500 mt-1">{{ $room->building?->name }} &middot; Musyrif: {{ $room->musyrif?->full_name ?? '-' }}</div>
                        <div class="mt-3 flex items-center justify-between text-xs font-semibold">
                            <span>Terisi {{ $room->active_placements_count }} / {{ $room->capacity }}</span>
                            <div class="flex items-center gap-2">
                                <span class="{{ $room->active_placements_count >= $room->capacity ? 'text-rose-600' : 'text-emerald-700' }}">
                                    {{ $room->active_placements_count >= $room->capacity ? 'Penuh' : 'Tersedia' }}
                                </span>
                                @can('update', $room)
                                    <button type="button" @click="editing = !editing" class="text-pondok-900 hover:underline">Ubah</button>
                                @endcan
                            </div>
                        </div>
                        @can('update', $room)
                            <form x-show="editing" x-cloak method="POST" action="{{ route('dormitories.rooms.update', $room) }}" class="mt-3 space-y-2 border-t pt-3">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="dormitory_building_id" value="{{ $room->dormitory_building_id }}">
                                <div class="grid grid-cols-2 gap-2">
                                    <input type="text" name="code" value="{{ $room->code }}" required class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                    <input type="number" name="capacity" min="{{ max(1, $room->active_placements_count) }}" value="{{ $room->capacity }}" required class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                </div>
                                <input type="text" name="name" value="{{ $room->name }}" required class="w-full rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                <select name="musyrif_staff_id" class="w-full rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                    <option value="">Tanpa Musyrif</option>
                                    @foreach ($staffMembers as $staff)
                                        <option value="{{ $staff->id }}" @selected($room->musyrif_staff_id === $staff->id)>{{ $staff->full_name }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="w-full rounded-lg bg-pondok-900 px-3 py-1.5 text-xs font-semibold text-white">Simpan Kamar</button>
                            </form>
                        @endcan
                    </div>
                @empty
                    <p class="text-sm text-slate-500 col-span-3">Belum ada kamar asrama terdaftar.</p>
                @endforelse
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="mb-3 text-base font-bold text-slate-900">Riwayat & Status Hunian Santri</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5">Santri</th>
                            <th class="px-4 py-2.5">Gedung & Kamar</th>
                            <th class="px-4 py-2.5">Tanggal Masuk</th>
                            <th class="px-4 py-2.5">Tanggal Keluar</th>
                            <th class="px-4 py-2.5">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($placements as $placement)
                            <tr>
                                <td class="px-4 py-2.5 font-medium text-slate-900">{{ $placement->student?->full_name }} ({{ $placement->student?->gender }})</td>
                                <td class="px-4 py-2.5 text-slate-700">{{ $placement->room?->building?->name }} / {{ $placement->room?->name }}</td>
                                <td class="px-4 py-2.5 text-slate-600">{{ $placement->started_at?->format('d M Y') }}</td>
                                <td class="px-4 py-2.5 text-slate-600">{{ $placement->ended_at?->format('d M Y') ?? '-' }}</td>
                                <td class="px-4 py-2.5">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold
                                        {{ match ($placement->status) {
                                            'active' => 'bg-emerald-50 text-emerald-700',
                                            'moved' => 'bg-amber-50 text-amber-800',
                                            default => 'bg-slate-100 text-slate-600',
                                        } }}">
                                        {{ ucfirst($placement->status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-6 text-center text-slate-500">Belum ada catatan penempatan asrama.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $placements->links() }}</div>
        </div>
    </div>
</x-layouts.app>

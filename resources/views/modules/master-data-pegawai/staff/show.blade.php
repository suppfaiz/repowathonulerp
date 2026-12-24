<x-layouts.app :title="$staff->full_name" :breadcrumbs="[['label' => 'Master Data'], ['label' => 'Guru & Pegawai', 'url' => route('master-data.staff.index')], ['label' => $staff->full_name]]">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="flex items-center gap-4">
            @if ($staff->photo_path)
                <img src="{{ route('master-data.staff.photo', $staff) }}" alt="Foto {{ $staff->full_name }}" class="h-20 w-20 rounded-xl border border-[#E2E8F0] object-cover" />
            @else
                <div class="flex h-20 w-20 items-center justify-center rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] text-lg font-bold text-pondok-900">
                    {{ strtoupper(substr($staff->full_name, 0, 2)) }}
                </div>
            @endif

            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-xl font-bold text-[#111827]">{{ $staff->full_name }}</h1>
                    <x-ui.badge variant="{{ $staff->personnel_category === 'guru_dan_pegawai' ? 'primary' : 'info' }}">
                        {{ \App\Modules\MasterDataPegawai\Models\StaffMember::PERSONNEL_CATEGORIES[$staff->personnel_category] ?? $staff->personnel_category }}
                    </x-ui.badge>
                    <x-ui.badge variant="{{ $staff->employment_status === 'nonaktif' ? 'neutral' : 'success' }}">
                        {{ \App\Modules\MasterDataPegawai\Models\StaffMember::EMPLOYMENT_STATUSES[$staff->employment_status] ?? $staff->employment_status }}
                    </x-ui.badge>
                </div>
                <p class="mt-1 text-sm text-[#64748B]">
                    NIP/NIY: <span class="font-mono font-medium text-[#111827]">{{ $staff->employee_number ?? '-' }}</span>
                    • ID Internal: <span class="font-mono text-xs">{{ $staff->public_id }}</span>
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @can('update', $staff)
                <a href="{{ route('master-data.staff.edit', $staff) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-xs font-medium text-pondok-900 hover:bg-[#F8FAFC]">
                    <x-icon name="pencil" class="h-3.5 w-3.5" />
                    Ubah Profil
                </a>
            @endcan

            @can('archive', $staff)
                <form method="POST" action="{{ route('master-data.staff.archive', $staff) }}" onsubmit="return confirm('Nonaktifkan dan arsipkan data SDM ini?');">
                    @csrf
                    @method('DELETE')
                    <x-ui.button type="submit" variant="danger" size="sm">Arsipkan</x-ui.button>
                </form>
            @endcan
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-ui.card title="Biodata & Kontak SDM" subtitle="Informasi kepegawaian dasar dan latar pendidikan.">
                <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs text-[#64748B]">Jenis Kelamin</dt>
                        <dd class="font-medium text-[#111827]">{{ $staff->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-[#64748B]">Tempat / Tanggal Lahir</dt>
                        <dd class="font-medium text-[#111827]">{{ $staff->birth_place ?? '-' }}, {{ $staff->birth_date?->format('d M Y') ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-[#64748B]">NIK</dt>
                        <dd class="font-mono text-xs text-[#111827]">{{ $staff->nik ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-[#64748B]">Tanggal Mulai Tugas</dt>
                        <dd class="font-medium text-[#111827]">{{ $staff->join_date?->format('d M Y') ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-[#64748B]">Nomor Telepon / WhatsApp</dt>
                        <dd class="font-medium text-[#111827]">{{ $staff->phone ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-[#64748B]">Email</dt>
                        <dd class="font-medium text-[#111827]">{{ $staff->email ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-[#64748B]">Pendidikan Terakhir & Bidang</dt>
                        <dd class="font-medium text-[#111827]">{{ collect([$staff->last_education, $staff->major_field])->filter()->implode(' — ') ?: '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-[#64748B]">Akun Pengguna Sistem</dt>
                        <dd class="font-medium text-[#111827]">{{ $staff->user ? $staff->user->name.' (@'.$staff->user->username.')' : 'Belum ditautkan' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs text-[#64748B]">Alamat</dt>
                        <dd class="font-medium text-[#111827]">{{ $staff->address ?? '-' }}</dd>
                    </div>
                </dl>
            </x-ui.card>

            @includeIf('modules.master-data-santri.documents._panel', [
                'ownerType' => 'staff',
                'ownerPublicId' => $staff->public_id,
                'documents' => $staff->documents,
                'canManage' => auth()->user()?->can('documents.manage') ?? false,
                'showGuardianFlag' => false,
            ])
        </div>

        <div class="space-y-6">
            @if ($staff->teacher)
                <x-ui.card title="Profil Tenaga Pendidik" subtitle="Data khusus Guru / Ustaz & pembina tahfidz.">
                    <dl class="space-y-3 text-xs">
                        <div>
                            <dt class="text-[#64748B]">Unit Penugasan Utama</dt>
                            <dd class="font-semibold text-[#111827]">{{ $staff->teacher->primaryEducationUnit ? $staff->teacher->primaryEducationUnit->code.' — '.$staff->teacher->primaryEducationUnit->name : '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[#64748B]">NUPTK</dt>
                            <dd class="font-mono text-[#111827]">{{ $staff->teacher->nuptk ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[#64748B]">Bidang Ajar / Spesialisasi</dt>
                            <dd class="font-medium text-[#111827]">{{ $staff->teacher->teaching_specialty ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[#64748B]">Status Sertifikasi</dt>
                            <dd class="font-medium text-[#111827]">{{ $staff->teacher->certification_status ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[#64748B]">Pembina Tahfidz</dt>
                            <dd class="font-medium text-[#111827]">{{ $staff->teacher->is_tahfidz_mentor ? 'Ya, Pembina Tahfidz' : 'Tidak' }}</dd>
                        </div>
                    </dl>
                </x-ui.card>
            @endif

            @if ($staff->employee)
                <x-ui.card title="Profil Staf / Pegawai" subtitle="Data unit kerja dan jabatan kependidikan.">
                    <dl class="space-y-3 text-xs">
                        <div>
                            <dt class="text-[#64748B]">Bagian / Departemen</dt>
                            <dd class="font-semibold text-[#111827]">{{ $staff->employee->department ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[#64748B]">Jabatan Struktural</dt>
                            <dd class="font-medium text-[#111827]">{{ $staff->employee->position_title ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[#64748B]">Jadwal / Shift Kerja</dt>
                            <dd class="font-medium text-[#111827]">{{ $staff->employee->work_shift ?? '-' }}</dd>
                        </div>
                    </dl>
                </x-ui.card>
            @endif
        </div>
    </div>
</x-layouts.app>

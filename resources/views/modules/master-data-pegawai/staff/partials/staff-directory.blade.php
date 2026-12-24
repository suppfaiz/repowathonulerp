<div class="space-y-4">
    <div class="rounded-xl border border-[#E2E8F0] bg-[#FFFFFF] p-4 shadow-xs">
        <div class="grid grid-cols-1 gap-3 md:grid-cols-5">
            <div class="md:col-span-2">
                <label for="staff-search" class="mb-1 block text-xs font-medium text-[#64748B]">Pencarian</label>
                <div class="relative">
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-[#64748B]" />
                    <input
                        id="staff-search"
                        type="search"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari nama, NIP/NIY, NUPTK, jabatan..."
                        class="w-full rounded-lg border border-[#E2E8F0] bg-[#FFFFFF] py-2 pl-9 pr-3 text-sm text-[#111827] placeholder-[#64748B] focus:border-pondok-900 focus:outline-none"
                    />
                </div>
            </div>

            <div>
                <label for="staff-category" class="mb-1 block text-xs font-medium text-[#64748B]">Kategori SDM</label>
                <select id="staff-category" wire:model.live="personnelCategoryFilter" class="w-full rounded-lg border border-[#E2E8F0] bg-[#FFFFFF] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none">
                    <option value="">Semua Kategori</option>
                    @foreach (\App\Modules\MasterDataPegawai\Models\StaffMember::PERSONNEL_CATEGORIES as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="staff-status" class="mb-1 block text-xs font-medium text-[#64748B]">Status Kepegawaian</label>
                <select id="staff-status" wire:model.live="employmentStatusFilter" class="w-full rounded-lg border border-[#E2E8F0] bg-[#FFFFFF] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none">
                    <option value="">Semua Status</option>
                    @foreach (\App\Modules\MasterDataPegawai\Models\StaffMember::EMPLOYMENT_STATUSES as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="staff-unit" class="mb-1 block text-xs font-medium text-[#64748B]">Unit Penugasan</label>
                <select id="staff-unit" wire:model.live="unitFilter" class="w-full rounded-lg border border-[#E2E8F0] bg-[#FFFFFF] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none">
                    <option value="">Semua Unit</option>
                    @foreach ($units as $unit)
                        <option value="{{ $unit->id }}">{{ $unit->code }} — {{ $unit->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-[#E2E8F0] pt-3">
            <div class="flex flex-wrap items-center gap-3 text-xs text-[#64748B]">
                <span>Total SDM cocok: <strong class="text-[#111827]">{{ $staffMembers->total() }}</strong></span>
                @can('create', \App\Modules\MasterDataPegawai\Models\StaffMember::class)
                    <select wire:model.live="archivedFilter" aria-label="Filter arsip SDM" class="rounded-md border border-[#E2E8F0] bg-[#F8FAFC] px-2 py-1 text-xs text-[#111827]">
                        <option value="active">Data Aktif</option>
                        <option value="archived">Data Terarsip</option>
                    </select>
                @endcan
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @can('export', \App\Modules\MasterDataPegawai\Models\StaffMember::class)
                    @if (Route::has('master-data.staff.export'))
                        @foreach (['xlsx' => 'Excel', 'csv' => 'CSV', 'pdf' => 'PDF'] as $fmt => $lbl)
                            <a
                                href="{{ route('master-data.staff.export', ['format' => $fmt, 'search' => $search, 'personnel_category' => $personnelCategoryFilter, 'employment_status' => $employmentStatusFilter, 'unit_id' => $unitFilter]) }}"
                                class="inline-flex items-center gap-1 rounded-lg border border-[#E2E8F0] bg-white px-2.5 py-1.5 text-xs font-medium text-pondok-900 hover:bg-[#F8FAFC]"
                            >
                                <x-icon name="download" class="h-3.5 w-3.5" />
                                {{ $lbl }}
                            </a>
                        @endforeach
                    @endif
                @endcan

                <button type="button" wire:click="clearFilters" class="rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-xs font-medium text-[#64748B] hover:bg-[#F8FAFC]">
                    Reset Filter
                </button>
            </div>
        </div>
    </div>

    <div class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-[#FFFFFF] shadow-xs">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#E2E8F0] text-sm">
                <thead class="bg-[#F8FAFC] text-left text-xs font-semibold uppercase tracking-wider text-[#64748B]">
                    <tr>
                        <th class="px-4 py-3">NIP / NIY</th>
                        <th class="px-4 py-3">Nama Lengkap</th>
                        <th class="px-4 py-3">Kategori</th>
                        <th class="px-4 py-3">Detail Tugas</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0] bg-[#FFFFFF]">
                    @forelse ($staffMembers as $staff)
                        <tr class="hover:bg-[#F8FAFC]">
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-[#111827]">
                                {{ $staff->employee_number ?? '-' }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-[#111827]">{{ $staff->full_name }}</div>
                                <div class="text-xs text-[#64748B]">
                                    {{ $staff->phone ?? '-' }}
                                    @if ($staff->user)
                                        • Akun: {{ $staff->user->username }}
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <x-ui.badge variant="{{ $staff->personnel_category === 'guru_dan_pegawai' ? 'primary' : 'info' }}">
                                    {{ \App\Modules\MasterDataPegawai\Models\StaffMember::PERSONNEL_CATEGORIES[$staff->personnel_category] ?? $staff->personnel_category }}
                                </x-ui.badge>
                            </td>
                            <td class="px-4 py-3 text-xs text-[#111827]">
                                @if ($staff->teacher)
                                    <div>
                                        Unit: {{ $staff->teacher->primaryEducationUnit?->code ?? '-' }}
                                        @if ($staff->teacher->teaching_specialty)
                                            • {{ $staff->teacher->teaching_specialty }}
                                        @endif
                                    </div>
                                @endif
                                @if ($staff->employee)
                                    <div class="text-[#64748B]">
                                        {{ $staff->employee->position_title ?? '-' }}
                                        @if ($staff->employee->department)
                                            ({{ $staff->employee->department }})
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <x-ui.badge variant="{{ $staff->employment_status === 'nonaktif' ? 'neutral' : 'success' }}">
                                    {{ \App\Modules\MasterDataPegawai\Models\StaffMember::EMPLOYMENT_STATUSES[$staff->employment_status] ?? $staff->employment_status }}
                                </x-ui.badge>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('master-data.staff.show', $staff) }}" class="text-xs font-medium text-pondok-900 hover:underline">Detail</a>
                                    @can('update', $staff)
                                        @if (! $staff->trashed())
                                            <a href="{{ route('master-data.staff.edit', $staff) }}" class="text-xs font-medium text-[#0D9488] hover:underline">Ubah</a>
                                        @endif
                                    @endcan
                                    @if ($staff->trashed())
                                        @can('restore', $staff)
                                            <form method="POST" action="{{ route('master-data.staff.restore', $staff->public_id) }}">
                                                @csrf
                                                <button type="submit" class="text-xs font-medium text-[#0D9488] hover:underline">Pulihkan</button>
                                            </form>
                                        @endcan
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-sm text-[#64748B]">
                                Tidak ada data guru/pegawai yang sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-[#E2E8F0] px-4 py-3">
            {{ $staffMembers->links() }}
        </div>
    </div>
</div>

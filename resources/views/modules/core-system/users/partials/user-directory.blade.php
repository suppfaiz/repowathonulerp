<x-ui.card>
    <div class="mb-4 grid gap-3 md:grid-cols-4">
        <div class="relative md:col-span-2">
            <x-icon name="search" class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-[#64748B]" />
            <input
                type="search" aria-label="Cari pengguna"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari nama, username, atau email..."
                class="w-full rounded-lg border border-[#E2E8F0] bg-[#FFFFFF] py-2 pl-9 pr-3 text-sm focus:border-pondok-900 focus:outline-none"
            >
        </div>

        <select aria-label="Filter peran" wire:model.live="roleFilter" class="rounded-lg border border-[#E2E8F0] bg-[#FFFFFF] px-3 py-2 text-sm focus:border-pondok-900 focus:outline-none">
            <option value="">Semua Peran</option>
            @foreach ($roles as $role)
                <option value="{{ $role->slug }}">{{ $role->name }}</option>
            @endforeach
        </select>

        <select aria-label="Filter status" wire:model.live="statusFilter" class="rounded-lg border border-[#E2E8F0] bg-[#FFFFFF] px-3 py-2 text-sm focus:border-pondok-900 focus:outline-none">
            <option value="">Semua Status</option>
            <option value="active">Aktif</option>
            <option value="inactive">Nonaktif</option>
            <option value="archived">Arsip</option>
        </select>
    </div>

    <div wire:loading.flex class="mb-3 items-center gap-2 text-xs text-[#64748B]">
        <x-icon name="refresh-cw" class="h-3.5 w-3.5 animate-spin" />
        Memuat data pengguna...
    </div>

    @if ($users->isEmpty())
        <x-ui.empty-state
            icon="users"
            title="Tidak ada pengguna ditemukan"
            description="Belum ada pengguna yang cocok dengan filter atau kata kunci pencarian saat ini."
        >
            @if ($search !== '' || $roleFilter !== '' || $statusFilter !== '')
                <x-ui.button variant="secondary" size="sm" wire:click="clearFilters">Reset Filter</x-ui.button>
            @endif
        </x-ui.empty-state>
    @else
        <div class="overflow-x-auto">
            <table class="system-list user-list min-w-full divide-y divide-[#E2E8F0] text-sm">
                <thead class="bg-[#F8FAFC] text-left text-xs font-semibold uppercase tracking-wider text-[#64748B]">
                    <tr>
                        <th class="px-4 py-3">Pengguna</th>
                        <th class="px-4 py-3">Peran</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Login Terakhir</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    @foreach ($users as $row)
                        <tr wire:key="user-{{ $row->public_id }}" class="hover:bg-[#F8FAFC]">
                            <td class="px-4 py-3">
                                <div class="font-semibold text-[#111827]">{{ $row->name }}</div>
                                <div class="text-xs text-[#64748B]">
                                    <span class="font-mono">{{ $row->username }}</span>
                                    @if ($row->email)
                                        &middot; {{ $row->email }}
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    @foreach ($row->roles as $role)
                                        <x-ui.badge variant="{{ $role->is_super_admin ? 'primary' : 'neutral' }}">{{ $role->name }}</x-ui.badge>
                                    @endforeach
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <x-ui.badge variant="{{ $row->is_active ? 'success' : 'danger' }}">
                                    {{ $row->trashed() ? 'Diarsipkan' : ($row->is_active ? 'Aktif' : 'Nonaktif') }}
                                </x-ui.badge>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-xs text-[#64748B]">
                                <span class="sm:hidden">Login terakhir · </span>{{ $row->last_login_at?->format('d M Y H:i') ?? 'Belum pernah' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-2">
                                    @unless ($row->trashed())
                                        @can('update', $row)
                                            <a href="{{ route('system.users.edit', $row) }}" class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-pondok-900 hover:bg-slate-50">Edit</a>
                                        @endcan
                                        @can('deactivate', $row)
                                            @include('modules.core-system.users.partials.action', [
                                                'action' => 'toggle-status', 'label' => $row->is_active ? 'Nonaktifkan' : 'Aktifkan',
                                                'message' => $row->is_active ? 'Pengguna tidak dapat mengakses sistem sampai diaktifkan kembali.' : 'Pengguna dapat kembali masuk dengan peran yang ditetapkan.',
                                                'danger' => $row->is_active,
                                            ])
                                        @endcan
                                    @endunless
                                    @can('archive', $row)
                                        @include('modules.core-system.users.partials.action', [
                                            'action' => $row->trashed() ? 'restore' : 'archive', 'label' => $row->trashed() ? 'Pulihkan' : 'Arsipkan',
                                            'message' => $row->trashed() ? 'Akun akan kembali ke daftar pengguna nonaktif.' : 'Akun disembunyikan dari daftar pengguna dan dapat dipulihkan melalui filter Arsip.',
                                            'danger' => ! $row->trashed(),
                                        ])
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $users->links() }}
        </div>
    @endif
</x-ui.card>

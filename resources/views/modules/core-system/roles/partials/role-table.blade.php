<x-ui.card>
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="relative w-full max-w-sm">
            <x-icon name="search" class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-[#64748B]" />
            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari peran atau deskripsi..."
                class="w-full rounded-lg border border-[#E2E8F0] bg-[#FFFFFF] py-2 pl-9 pr-3 text-sm focus:border-pondok-900 focus:outline-none"
            >
        </div>
        <span class="text-xs text-[#64748B]">Total: {{ $roles->count() }} peran</span>
    </div>

    @if ($roles->isEmpty())
        <x-ui.empty-state
            icon="shield-check"
            title="Peran tidak ditemukan"
            description="Ubah kata kunci pencarian untuk menampilkan daftar peran."
        />
    @else
        <div class="overflow-x-auto">
            <table class="system-list role-list min-w-full divide-y divide-[#E2E8F0] text-sm">
                <thead class="bg-[#F8FAFC] text-left text-xs font-semibold uppercase tracking-wider text-[#64748B]">
                    <tr>
                        <th class="px-4 py-3">Peran</th>
                        <th class="px-4 py-3">Deskripsi</th>
                        <th class="px-4 py-3 text-center">Pengguna</th>
                        <th class="px-4 py-3 text-center">Izin</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    @foreach ($roles as $role)
                        <tr class="hover:bg-[#F8FAFC]">
                            <td class="px-4 py-3">
                                <div class="font-semibold text-[#111827]">{{ $role->name }}</div>
                                <div class="font-mono text-xs text-[#64748B]">{{ $role->slug }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs text-[#64748B]">{{ $role->description }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-center">
                                <x-ui.badge variant="neutral">{{ $role->users_count }}<span class="sm:hidden"> pengguna</span></x-ui.badge>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-center">
                                <x-ui.badge variant="{{ $role->is_super_admin ? 'primary' : 'success' }}">
                                    {{ $role->is_super_admin ? 'Akses Penuh' : $role->permissions_count }}@unless ($role->is_super_admin)<span class="sm:hidden"> izin</span>@endunless
                                </x-ui.badge>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                @can('update', $role)
                                    <a href="{{ route('system.roles.edit', $role) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-[#E2E8F0] bg-[#FFFFFF] px-3 py-1.5 text-xs font-medium text-pondok-900 hover:bg-[#F8FAFC]">
                                        <x-icon name="pencil" class="h-3.5 w-3.5" />
                                        Kelola Izin
                                    </a>
                                    @can('delete', $role)
                                        <form class="inline" method="POST" action="{{ route('system.roles.destroy', $role) }}" id="delete-role-{{ $role->id }}" x-data>
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" class="ml-1 cursor-pointer px-2 py-1 text-xs text-red-700" @click="$dispatch('confirm-action', {
                                                title: @js('Hapus peran '.$role->name.'?'), message: 'Peran beserta aturan aksesnya akan dihapus secara permanen.',
                                                formId: 'delete-role-{{ $role->id }}', confirmLabel: 'Hapus'
                                            })">Hapus</button>
                                        </form>
                                    @endcan
                                @else
                                    <span class="text-xs text-[#64748B]">{{ $role->is_super_admin ? 'Dilindungi' : 'Hanya Lihat' }}</span>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-ui.card>

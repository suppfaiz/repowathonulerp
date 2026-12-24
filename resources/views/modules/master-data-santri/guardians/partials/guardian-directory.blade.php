<div class="space-y-4">
    <div class="rounded-xl border border-[#E2E8F0] bg-[#FFFFFF] p-4 shadow-xs">
        <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
            <div class="md:col-span-2">
                <label for="guardian-search" class="mb-1 block text-xs font-medium text-[#64748B]">Pencarian</label>
                <input id="guardian-search" type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nama wali, nomor HP/WA, NIK, atau email..." class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none" />
            </div>
            <div>
                <label for="guardian-status" class="mb-1 block text-xs font-medium text-[#64748B]">Status</label>
                <select id="guardian-status" wire:model.live="statusFilter" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none">
                    <option value="">Semua Status</option>
                    <option value="active">Aktif</option>
                    <option value="inactive">Nonaktif</option>
                </select>
            </div>
        </div>
    </div>

    @if ($guardians->isEmpty())
        <x-ui.empty-state icon="user-check" title="Belum ada data wali santri" description="Tambahkan data orang tua atau wali lalu tautkan ke profil santri terkait." />
    @else
        <div class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-[#FFFFFF] shadow-xs">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#E2E8F0] text-left text-sm">
                    <thead class="bg-[#F8FAFC] text-xs font-semibold uppercase tracking-wider text-[#64748B]">
                        <tr>
                            <th class="px-4 py-3">Nama Wali</th>
                            <th class="px-4 py-3">Kontak</th>
                            <th class="px-4 py-3">Akun Portal</th>
                            <th class="px-4 py-3">Anak Tertaut</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0] bg-[#FFFFFF]">
                        @foreach ($guardians as $guardian)
                            <tr wire:key="guardian-{{ $guardian->id }}" class="hover:bg-[#F8FAFC]">
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-[#111827]">{{ $guardian->full_name }}</div>
                                    <div class="text-xs text-[#64748B]">{{ $guardian->occupation ?? '-' }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    <div class="font-medium text-[#111827]">{{ $guardian->phone }}</div>
                                    <div class="text-[#64748B]">{{ $guardian->email ?? '-' }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    @if ($guardian->user)
                                        <x-ui.badge variant="success">{{ $guardian->user->username }}</x-ui.badge>
                                    @else
                                        <span class="text-[#64748B]">Belum ditautkan</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-xs font-semibold text-pondok-900">
                                    {{ $guardian->students_count }} santri
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-xs">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('master-data.guardians.show', $guardian) }}" class="rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 font-medium text-pondok-900 hover:bg-[#F8FAFC]">Detail</a>
                                        @can('update', $guardian)
                                            <a href="{{ route('master-data.guardians.edit', $guardian) }}" class="rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 font-medium text-[#111827] hover:bg-[#F8FAFC]">Edit</a>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-[#E2E8F0] px-4 py-3">{{ $guardians->links() }}</div>
        </div>
    @endif
</div>

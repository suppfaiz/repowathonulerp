<div class="space-y-4">
    <div class="rounded-xl border border-[#E2E8F0] bg-[#FFFFFF] p-4 shadow-xs">
        <div class="grid grid-cols-1 gap-3 md:grid-cols-6">
            <div class="md:col-span-2">
                <label for="audit-search" class="mb-1 block text-xs font-medium text-[#64748B]">Pencarian</label>
                <div class="relative">
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-[#64748B]" />
                    <input
                        id="audit-search"
                        type="search"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari aktor, event, deskripsi, atau IP..."
                        class="w-full rounded-lg border border-[#E2E8F0] bg-[#FFFFFF] py-2 pl-9 pr-3 text-sm text-[#111827] placeholder-[#64748B] focus:border-pondok-900 focus:outline-none"
                    />
                </div>
            </div>

            <div>
                <label for="audit-module" class="mb-1 block text-xs font-medium text-[#64748B]">Modul</label>
                <select
                    id="audit-module"
                    wire:model.live="moduleFilter"
                    class="w-full rounded-lg border border-[#E2E8F0] bg-[#FFFFFF] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none"
                >
                    <option value="">Semua Modul</option>
                    @foreach ($modules as $module)
                        <option value="{{ $module }}">{{ $module }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="audit-event" class="mb-1 block text-xs font-medium text-[#64748B]">Event</label>
                <select
                    id="audit-event"
                    wire:model.live="eventFilter"
                    class="w-full rounded-lg border border-[#E2E8F0] bg-[#FFFFFF] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none"
                >
                    <option value="">Semua Event</option>
                    @foreach ($events as $event)
                        <option value="{{ $event }}">{{ $event }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="audit-from" class="mb-1 block text-xs font-medium text-[#64748B]">Dari Tanggal</label>
                <input
                    id="audit-from"
                    type="date"
                    wire:model.live="dateFrom"
                    class="w-full rounded-lg border border-[#E2E8F0] bg-[#FFFFFF] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none"
                />
            </div>

            <div>
                <label for="audit-to" class="mb-1 block text-xs font-medium text-[#64748B]">Sampai Tanggal</label>
                <input
                    id="audit-to"
                    type="date"
                    wire:model.live="dateTo"
                    class="w-full rounded-lg border border-[#E2E8F0] bg-[#FFFFFF] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none"
                />
            </div>
        </div>

        <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-[#E2E8F0] pt-3">
            <div class="flex items-center gap-2 text-xs text-[#64748B]">
                <span>Total entri cocok: <strong class="text-[#111827]">{{ $logs->total() }}</strong></span>
                <span wire:loading class="inline-flex items-center gap-1 text-pondok-900">
                    <span class="h-2 w-2 animate-pulse rounded-full bg-pondok-900"></span>
                    Memuat data...
                </span>
            </div>

            @if ($search !== '' || $moduleFilter !== '' || $eventFilter !== '' || $dateFrom !== '' || $dateTo !== '')
                <button
                    type="button"
                    wire:click="clearFilters"
                    class="text-xs font-medium text-pondok-900 hover:underline"
                >
                    Reset Filter
                </button>
            @endif
        </div>
    </div>

    @if ($logs->isEmpty())
        <x-ui.empty-state
            icon="file-text"
            title="Belum ada entri audit log"
            description="Tidak ditemukan rekaman audit yang sesuai dengan filter atau pencarian Anda."
        />
    @else
        <div class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-[#FFFFFF] shadow-xs">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#E2E8F0] text-left text-sm">
                    <thead class="bg-[#F8FAFC] text-xs font-semibold uppercase tracking-wider text-[#64748B]">
                        <tr>
                            <th class="px-4 py-3">Waktu</th>
                            <th class="px-4 py-3">Aktor</th>
                            <th class="px-4 py-3">Modul &amp; Event</th>
                            <th class="px-4 py-3">Deskripsi &amp; Detail</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0] bg-[#FFFFFF]">
                        @foreach ($logs as $log)
                            <tr wire:key="audit-log-{{ $log->id }}" class="align-top hover:bg-[#F8FAFC]">
                                <td class="whitespace-nowrap px-4 py-3 text-xs text-[#64748B]">
                                    <div class="font-medium text-[#111827]">{{ $log->created_at?->format('d M Y H:i:s') }}</div>
                                    <div class="mt-0.5 text-[11px]">#{{ $log->id }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    <div class="font-semibold text-[#111827]">{{ $log->actor_name }}</div>
                                    <div class="mt-0.5 text-[#64748B]">IP: {{ $log->actor_ip ?? '-' }}</div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs">
                                    <x-ui.badge variant="neutral">{{ $log->module }}</x-ui.badge>
                                    <div class="mt-1 font-mono text-[11px] text-pondok-900">{{ $log->event }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs text-[#111827]" x-data="{ open: false }">
                                    <div>{{ $log->description }}</div>
                                    @if ($log->auditable_type)
                                        <div class="mt-0.5 text-[11px] text-[#64748B]">
                                            Target: {{ class_basename($log->auditable_type) }} #{{ $log->auditable_id ?? '-' }}
                                        </div>
                                    @endif

                                    @if (! empty($log->old_values) || ! empty($log->new_values))
                                        <button
                                            type="button"
                                            x-on:click="open = ! open"
                                            class="mt-1.5 text-[11px] font-medium text-pondok-900 hover:underline"
                                        >
                                            <span x-show="! open">Lihat detail perubahan</span>
                                            <span x-show="open" x-cloak>Tutup detail perubahan</span>
                                        </button>

                                        <div x-show="open" x-cloak class="mt-2 grid grid-cols-1 gap-2 rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] p-2.5 lg:grid-cols-2">
                                            <div>
                                                <div class="mb-1 text-[11px] font-semibold uppercase text-[#64748B]">Sebelum</div>
                                                <pre class="overflow-x-auto text-[11px] text-[#111827]">{{ json_encode($log->old_values ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                            </div>
                                            <div>
                                                <div class="mb-1 text-[11px] font-semibold uppercase text-[#64748B]">Sesudah</div>
                                                <pre class="overflow-x-auto text-[11px] text-[#111827]">{{ json_encode($log->new_values ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                            </div>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-[#E2E8F0] bg-[#FFFFFF] px-4 py-3">
                {{ $logs->links() }}
            </div>
        </div>
    @endif
</div>

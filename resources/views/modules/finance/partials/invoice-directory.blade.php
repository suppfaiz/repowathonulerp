<div x-data="{ filters: false }">
    <div class="fin-tools" :class="{ 'is-open': filters }">
        <div class="fin-search">
            <x-icon name="search" class="size-4" />
            <input type="search" wire:model.live.debounce.300ms="search" aria-label="Cari tagihan" placeholder="Nama, NIS, atau nomor tagihan">
        </div>
        <button type="button" class="fin-button fin-filter" @click="filters = !filters" :aria-expanded="filters" aria-label="Filter tagihan">
            <x-icon name="sliders" />
        </button>
        <select wire:model.live="status" aria-label="Status tagihan">
            <option value="">Semua status</option>
            <option value="unpaid">Belum lunas</option>
            <option value="partial">Sebagian terbayar</option>
            <option value="paid">Lunas</option>
            <option value="void">Dibatalkan</option>
        </select>
        <select wire:model.live="feeTypeId" aria-label="Jenis biaya">
            <option value="">Semua biaya</option>
            @foreach ($feeTypes as $fee)
                <option value="{{ $fee->id }}">{{ $fee->name }}</option>
            @endforeach
        </select>
        <label><input type="checkbox" wire:model.live="onlyOverdue"> Lewat jatuh tempo</label>
        @if ($search !== '' || $status !== '' || $feeTypeId !== '' || $onlyOverdue)
            <button type="button" class="fin-reset" wire:click="clearFilters">Reset filter</button>
        @endif
    </div>
    @if ($invoices->isEmpty())
        <div class="fin-empty">
            <x-icon name="file-text" />
            <strong>{{ $search !== '' || $status !== '' || $feeTypeId !== '' || $onlyOverdue ? 'Tidak ada tagihan yang sesuai' : 'Belum ada tagihan' }}</strong>
        </div>
    @else
        <table class="fin-table" aria-label="Tagihan santri">
            <thead>
                <tr>
                    <th>Santri</th>
                    <th>Tagihan</th>
                    <th>Jatuh tempo</th>
                    <th>Sisa tagihan</th>
                    <th>Status</th>
                    <th><span class="sr-only">Aksi</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($invoices as $inv)
                    <tr wire:key="invoice-{{ $inv->public_id }}">
                        <td>
                            <strong>{{ $inv->student?->full_name ?? '—' }}</strong>
                            <small>NIS {{ $inv->student?->nis ?? '—' }}</small>
                        </td>
                        <td>
                            {{ $inv->feeType?->name }} @if ($inv->billing_period) · {{ $inv->billing_period }} @endif
                            <small>{{ $inv->invoice_number }}</small>
                        </td>
                        <td @class(['text-rose-700' => $inv->is_overdue])>
                            <span class="fin-mobile-label">Jatuh tempo</span>
                            {{ $inv->due_date?->translatedFormat('d M Y') }}
                            @if ($inv->is_overdue)<small class="!text-rose-700">Terlambat</small>@endif
                        </td>
                        <td>
                            <details>
                                <summary aria-label="Rincian sisa tagihan Rp {{ number_format($inv->remaining_balance, 0, ',', '.') }}">Rp {{ number_format($inv->remaining_balance, 0, ',', '.') }}</summary>
                                @if ((float) $inv->discount_amount > 0)
                                    <small>Potongan Rp {{ number_format((float) $inv->discount_amount, 0, ',', '.') }}</small>
                                @endif
                                <small>Neto Rp {{ number_format((float) $inv->net_amount, 0, ',', '.') }}</small>
                                <small>Dibayar Rp {{ number_format((float) $inv->paid_amount, 0, ',', '.') }}</small>
                            </details>
                        </td>
                        <td><span class="fin-status" data-state="{{ $inv->status }}">{{ $inv->statusLabel() }}</span></td>
                        <td><a href="{{ route('finance.invoices.show', $inv) }}" class="fin-button">Detail <x-icon name="chevron-right" /></a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if ($invoices->hasPages())
            <div class="border-t border-slate-200 p-4">{{ $invoices->links() }}</div>
        @endif
    @endif
</div>

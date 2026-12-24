<div class="space-y-3 rounded-xl border border-slate-200 bg-white p-4 [overflow-wrap:anywhere]">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <strong class="text-sm font-semibold text-slate-900">{{ $invoice->feeType?->name }}</strong>
        <span class="fin-status" data-state="{{ $invoice->status }}">{{ $invoice->statusLabel() }}</span>
    </div>
    <div class="text-xs text-slate-500">
        <p>{{ $invoice->invoice_number }} @if ($invoice->billing_period) · {{ $invoice->billing_period }} @endif</p>
        <p>Jatuh tempo {{ $invoice->due_date?->translatedFormat('d M Y') }}</p>
    </div>
    <dl class="flex flex-wrap justify-between gap-2 text-xs text-slate-600">
        <div><dt>Total tagihan</dt><dd class="font-medium text-slate-900">Rp {{ number_format((float) $invoice->net_amount, 0, ',', '.') }}</dd></div>
        <div><dt>Sisa tagihan</dt><dd class="font-semibold text-slate-900">Rp {{ number_format($invoice->remaining_balance, 0, ',', '.') }}</dd></div>
    </dl>
    @foreach ($invoice->payments as $payment)
        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 pt-3 text-xs">
            <div>
                <p class="text-slate-500">{{ $payment->receipt_number }}</p>
                <p class="font-semibold text-emerald-700">Dibayar Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</p>
            </div>
            <a href="{{ route('portal.operational.receipt', $payment) }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-emerald-50 px-3 font-semibold text-emerald-700 hover:bg-emerald-100 max-sm:w-full">
                <x-icon name="download" class="size-4" /> Unduh Kuitansi PDF
            </a>
        </div>
    @endforeach
    @if (auth()->user()->hasRole('wali-santri') && $invoice->remaining_balance > 0)
        @if ($invoice->latestTransfer?->status === 'pending')
            <a href="{{ route('portal.billing.pay', $invoice) }}" class="flex min-h-11 items-center justify-center gap-2 rounded-xl bg-amber-50 px-3 text-sm font-semibold text-amber-800">
                <x-icon name="clock" class="size-4" /> Menunggu verifikasi
            </a>
        @else
            @if ($invoice->latestTransfer?->status === 'rejected')
                <p class="rounded-lg bg-rose-50 p-3 text-sm text-rose-800">Bukti ditolak. {{ $invoice->latestTransfer->rejection_reason }}</p>
            @endif
            <a href="{{ route('portal.billing.pay', $invoice) }}" class="fin-button primary min-h-11">
                <x-icon name="wallet" /> {{ $invoice->latestTransfer?->status === 'rejected' ? 'Kirim ulang bukti' : 'Bayar' }}
            </a>
        @endif
    @endif
</div>

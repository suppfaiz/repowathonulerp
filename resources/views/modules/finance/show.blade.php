<x-layouts.app title="Detail Tagihan & Kasir">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('finance.index') }}" class="text-xs font-semibold text-pondok-900 hover:underline">&larr; Kembali ke Keuangan Pondok</a>
                <h1 class="mt-1 text-xl font-bold text-slate-900">Tagihan {{ $invoice->invoice_number }}</h1>
                <p class="text-sm text-slate-600">{{ $invoice->student?->full_name }} (NIS {{ $invoice->student?->nis }}) &middot; {{ $invoice->feeType?->name }}</p>
            </div>
            <span class="rounded-full px-3 py-1 text-xs font-bold uppercase
                {{ match ($invoice->status) {
                    'paid' => 'bg-emerald-100 text-emerald-800',
                    'partial' => 'bg-amber-100 text-amber-800',
                    'void' => 'bg-slate-200 text-slate-600',
                    default => 'bg-rose-100 text-rose-800',
                } }}">
                {{ $invoice->statusLabel() }}
            </span>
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

        @if ($invoice->latestTransfer?->status === 'pending')
            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-amber-50 p-4 text-sm text-amber-900">
                <p>Wali sudah mengirim bukti transfer. Periksa mutasi sebelum mencatat pembayaran lagi.</p>
                @can('finance.collect_payment')
                    <a href="{{ route('finance.reconciliation.index') }}" class="font-semibold underline">Buka rekonsiliasi</a>
                @endcan
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 space-y-3">
                <h2 class="text-sm font-bold text-slate-900">Rincian Saldo Tagihan</h2>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Nominal Bruto</dt><dd class="font-medium">Rp {{ number_format((float) $invoice->gross_amount, 0, ',', '.') }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Potongan / Beasiswa</dt><dd class="font-medium text-emerald-700">- Rp {{ number_format((float) $invoice->discount_amount, 0, ',', '.') }}</dd></div>
                    @if ($invoice->discount_note)
                        <div class="text-xs text-slate-500">Catatan Beasiswa: {{ $invoice->discount_note }}</div>
                    @endif
                    <div class="flex justify-between border-t pt-2"><dt class="font-semibold text-slate-700">Total Neto Wajib Bayar</dt><dd class="font-bold text-slate-900">Rp {{ number_format((float) $invoice->net_amount, 0, ',', '.') }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Total Terbayar Sah</dt><dd class="font-semibold text-emerald-700">Rp {{ number_format((float) $invoice->paid_amount, 0, ',', '.') }}</dd></div>
                    <div class="flex justify-between border-t pt-2"><dt class="font-bold text-slate-900">Sisa Tagihan</dt><dd class="text-lg font-bold text-rose-700">Rp {{ number_format($invoice->remaining_balance, 0, ',', '.') }}</dd></div>
                    <div class="flex justify-between text-xs text-slate-500"><dt>Jatuh Tempo</dt><dd>{{ $invoice->due_date?->format('d M Y') }}</dd></div>
                </dl>

                @can('void', $invoice)
                    @if ($invoice->status !== 'void' && (float) $invoice->paid_amount <= 0)
                        <form method="POST" action="{{ route('finance.invoices.void', $invoice) }}" class="mt-4 border-t pt-4 space-y-2">
                            @csrf
                            <label class="block text-xs font-semibold text-rose-700">Batalkan (Void) Tagihan</label>
                            <input type="text" name="void_reason" required minlength="5" placeholder="Alasan wajib pembatalan tagihan..."
                                class="w-full rounded-xl border border-rose-300 px-3 py-2 text-xs">
                            <button type="submit" class="w-full rounded-xl border border-rose-300 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100">
                                Void Tagihan
                            </button>
                        </form>
                    @endif
                @endcan
            </div>

            <div class="lg:col-span-2 space-y-5">
                @can('collectPayment', $invoice)
                    @if ($invoice->remaining_balance > 0 && $invoice->status !== 'void')
                        <div class="rounded-2xl border border-slate-200 bg-white p-5">
                            <h2 class="text-sm font-bold text-slate-900">Kasir Manual Bendahara (Pembayaran Parsial / Lunas)</h2>
                            <form method="POST" action="{{ route('finance.payments.store', $invoice) }}" class="mt-3 grid grid-cols-1 md:grid-cols-2 gap-3">
                                @csrf
                                <div>
                                    <label class="block text-xs font-medium text-slate-600 mb-1">Nominal Bayar (Maks Rp {{ number_format($invoice->remaining_balance, 0, ',', '.') }})</label>
                                    <input type="number" name="amount" step="0.01" min="1" max="{{ $invoice->remaining_balance }}"
                                        value="{{ $invoice->remaining_balance }}" required
                                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-600 mb-1">Metode Pembayaran</label>
                                    <select name="payment_method" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                        <option value="tunai">Tunai Kasir</option>
                                        <option value="transfer_manual">Transfer Manual Terverifikasi</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-600 mb-1">No. Referensi Transfer (Opsional)</label>
                                    <input type="text" name="reference_number" placeholder="Ref Mutasi Bank"
                                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-600 mb-1">Catatan</label>
                                    <input type="text" name="notes" placeholder="Catatan kasir..."
                                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                </div>
                                <div class="md:col-span-2">
                                    <button type="submit" class="rounded-xl bg-pondok-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#064735]">
                                        Simpan Pembayaran & Terbitkan Kuitansi
                                    </button>
                                </div>
                            </form>
                        </div>
                    @endif
                @endcan

                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h2 class="mb-3 text-sm font-bold text-slate-900">Riwayat Pembayaran & Kuitansi PDF</h2>
                    <div class="space-y-3">
                        @forelse ($invoice->payments as $payment)
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 rounded-xl border border-slate-200 p-3.5">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-slate-900">{{ $payment->receipt_number }}</span>
                                        <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $payment->status === 'valid' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                            {{ $payment->statusLabel() }}
                                        </span>
                                    </div>
                                    <div class="text-xs text-slate-600 mt-0.5">
                                        Rp {{ number_format((float) $payment->amount, 0, ',', '.') }} &middot; {{ strtoupper(str_replace('_', ' ', $payment->payment_method)) }} &middot; Kasir: {{ $payment->receiver?->name ?? '-' }} &middot; {{ $payment->paid_at?->format('d M Y H:i') }}
                                    </div>
                                    @if ($payment->status === 'voided' && $payment->void_reason)
                                        <div class="text-xs text-rose-600 mt-1">Alasan Void: {{ $payment->void_reason }}</div>
                                    @endif
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('finance.payments.receipt', $payment) }}" target="_blank"
                                        class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                        Unduh PDF Kuitansi
                                    </a>
                                    @can('void', $payment)
                                        @if ($payment->status === 'valid')
                                            <form method="POST" action="{{ route('finance.payments.void', $payment) }}" class="flex items-center gap-1.5">
                                                @csrf
                                                <input type="text" name="void_reason" required minlength="5" placeholder="Alasan void..."
                                                    class="w-36 rounded-lg border border-rose-300 px-2.5 py-1 text-xs">
                                                <button type="submit" class="rounded-lg bg-rose-600 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-rose-700">
                                                    Void
                                                </button>
                                            </form>
                                        @endif
                                    @endcan
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-slate-500">Belum ada pembayaran yang tercatat pada tagihan ini.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>

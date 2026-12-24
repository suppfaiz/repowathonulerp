<x-layouts.app title="Bayar tagihan" :breadcrumbs="[['label' => 'Billing', 'url' => route('portal.billing.index', ['student' => $invoice->student->public_id])], ['label' => 'Bayar']]">
    @php
        $submission = $invoice->latestTransfer;
        $back = route('portal.billing.index', ['student' => $invoice->student->public_id]);
    @endphp
    <div class="finance mx-auto max-w-2xl">
        <h1 class="hidden text-2xl font-bold tracking-tight lg:block">Bayar tagihan</h1>
        <section class="rounded-2xl bg-[#064735] p-5 text-white lg:mt-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold">{{ $invoice->feeType?->name }}</h2>
                    <p class="mt-1 text-sm text-emerald-100">{{ $invoice->student->full_name }} @if ($invoice->billing_period) · {{ $invoice->billing_period }} @endif</p>
                </div>
                <div>
                    <p class="text-xs text-emerald-100">Sisa tagihan</p>
                    <strong class="text-2xl tracking-tight">Rp {{ number_format($invoice->remaining_balance, 0, ',', '.') }}</strong>
                </div>
            </div>
        </section>
        @if ($errors->any())
            <div role="alert" class="mt-4 rounded-xl bg-rose-50 p-4 text-rose-800">
                @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif
        @if ($invoice->remaining_balance <= 0)
            <div class="fin-panel p-5">Tagihan sudah lunas. Kuitansi pembayaran tersedia di Billing.</div>
        @elseif ($submission?->status === 'pending')
            <div class="fin-panel p-5">
                <h2 class="flex items-center gap-2 font-semibold text-amber-800"><x-icon name="clock" /> Menunggu verifikasi bendahara</h2>
                <p class="mt-3">Bukti transfer Rp {{ number_format((float) $submission->amount, 0, ',', '.') }} untuk {{ $invoice->invoice_number }} sudah diterima. Jangan transfer ulang.</p>
                <p class="mt-2 text-slate-600">Saldo dan kuitansi akan diperbarui setelah bendahara mencocokkan mutasi bank.</p>
            </div>
        @elseif (! $bank)
            <div class="fin-panel p-5">
                <h2 class="font-semibold">Rekening pondok belum tersedia</h2>
                <p class="mt-2 text-slate-600">Hubungi bendahara sebelum melakukan transfer. Kode bayar Anda {{ $invoice->invoice_number }}.</p>
            </div>
        @else
            @if ($submission?->status === 'rejected')
                <p class="mt-4 rounded-xl bg-rose-50 p-4 text-rose-800">Bukti ditolak. {{ $submission->rejection_reason }} Periksa data sebelum mengirim ulang bukti.</p>
            @endif
            <section class="fin-panel p-5">
                <h2 class="mb-4 flex items-center gap-2 text-base font-semibold"><x-icon name="wallet" class="size-5 text-emerald-700" /> Transfer ke {{ $bank['bank'] }}</h2>
                @foreach (['Nomor rekening' => $bank['number'], 'Kode bayar' => $invoice->invoice_number] as $label => $value)
                    <div class="flex items-center justify-between gap-2 border-t border-slate-100 py-3" x-data="{ copied: false, failed: false }">
                        <div>
                            <p class="text-xs text-slate-500">{{ $label }}</p>
                            <strong class="text-base select-all">{{ $value }}</strong>
                            @if ($loop->first)<p class="text-sm text-slate-600">a.n. {{ $bank['holder'] }}</p>@endif
                        </div>
                        <button class="fin-button" type="button" data-copy="{{ $value }}" aria-label="Salin {{ strtolower($label) }}"
                            @click="navigator.clipboard ? navigator.clipboard.writeText($el.dataset.copy).then(() => { copied = true; setTimeout(() => copied = false, 2000) }).catch(() => failed = true) : failed = true"
                            x-text="copied ? 'Tersalin' : (failed ? 'Salin manual' : 'Salin')">Salin</button>
                    </div>
                @endforeach
                <p class="rounded-xl bg-emerald-50 p-3 text-sm text-emerald-900">Masukkan kode bayar di berita transfer. Setelah transfer berhasil, unggah buktinya di bawah.</p>
            </section>
            <form class="fin-panel transfer-form" method="POST" enctype="multipart/form-data" action="{{ route('portal.billing.submit', $invoice) }}">
                @csrf
                <input type="hidden" name="destination_number" value="{{ $bank['number'] }}">
                <h2 class="text-base font-semibold">Konfirmasi transfer</h2>
                <div class="fin-pair">
                    <label>Nominal transfer (Rp)
                        <input type="number" name="amount" min="1" step="0.01" max="{{ $invoice->remaining_balance }}" required value="{{ old('amount', $invoice->remaining_balance) }}">
                    </label>
                    <label>Tanggal transfer
                        <input type="date" name="transfer_date" required max="{{ today()->toDateString() }}" value="{{ old('transfer_date', today()->toDateString()) }}">
                    </label>
                </div>
                <label>Nama pemilik rekening pengirim
                    <input name="sender_name" required maxlength="120" value="{{ old('sender_name') }}" autocomplete="name">
                </label>
                <label>Nomor referensi bank (opsional)
                    <input name="sender_reference" maxlength="100" value="{{ old('sender_reference') }}" placeholder="Nomor transaksi pada bukti transfer">
                </label>
                <label>Bukti transfer atau tangkapan layar kode bayar
                    <input type="file" name="proof" accept="image/jpeg,image/png,image/webp,application/pdf" required>
                    <small>JPG, PNG, WEBP, atau PDF hingga 5 MB. Jangan sertakan PIN atau OTP.</small>
                </label>
                <button type="submit" class="fin-button primary"><x-icon name="upload" /> Kirim bukti pembayaran</button>
            </form>
        @endif
        <a class="mt-4 inline-flex items-center gap-2 py-2 text-sm font-medium text-emerald-700" href="{{ $back }}"><x-icon name="arrow-left" class="size-4" /> Kembali ke Billing</a>
    </div>
</x-layouts.app>

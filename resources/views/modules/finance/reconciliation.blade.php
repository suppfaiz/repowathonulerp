@php $timezone = app(\App\Modules\SystemSettingsAudit\Services\SettingService::class)->get('pondok.timezone', 'Asia/Jakarta'); @endphp
<x-layouts.app title="Rekonsiliasi"  :breadcrumbs="[['label' => 'Keuangan Pondok', 'url' => route('finance.index')], ['label' => 'Rekonsiliasi']]">
    <div class="finance mx-auto max-w-4xl">
        <header class="fin-head">
            <h1>Rekonsiliasi transfer</h1>
            <span class="fin-status" data-state="partial">{{ $pending }} menunggu</span>
        </header>
        @if ($errors->any())
            <div class="mt-4 rounded-xl bg-rose-50 p-4 text-rose-800" role="alert">
                @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif
        @can('settings.update')
            <details class="fin-panel" @if (! $bank || $errors->hasAny(['bank','number','holder'])) open @endif>
                <summary class="px-5 py-4 font-semibold">Rekening tujuan {{ $bank ? '· '.$bank['bank'].' '.$bank['number'] : 'belum diatur' }}</summary>
                <form class="transfer-form border-t border-slate-100" method="POST" action="{{ route('finance.reconciliation.bank') }}">
                    @csrf
                    @method('PUT')
                    <p class="text-sm text-slate-600">Rekening ini akan ditampilkan kepada wali saat memilih Bayar. Periksa nama pemilik dan nomor rekening resmi pondok.</p>
                    <div class="fin-pair">
                        <label>Nama bank<input name="bank" required maxlength="80" value="{{ old('bank', $bank['bank'] ?? '') }}"></label>
                        <label>Nomor rekening<input name="number" inputmode="numeric" required pattern="[0-9]{5,34}" value="{{ old('number', $bank['number'] ?? '') }}"></label>
                    </div>
                    <label>Atas nama<input name="holder" required maxlength="120" value="{{ old('holder', $bank['holder'] ?? '') }}"></label>
                    <button type="submit" class="fin-button primary justify-self-end">Simpan rekening</button>
                </form>
            </details>
        @else
            @unless ($bank)
                <p class="mt-4 rounded-xl bg-amber-50 p-3 text-amber-900">Minta administrator mengatur rekening tujuan sebelum wali melakukan transfer.</p>
            @endunless
        @endcan
        <nav class="mt-5 flex flex-wrap gap-2" aria-label="Status rekonsiliasi">
            @foreach (['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'] as $key => $label)
                <a href="{{ route('finance.reconciliation.index', ['status' => $key]) }}" @class(['fin-button', 'primary' => $status === $key]) @if ($status === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        @forelse ($transfers as $transfer)
            @php
                $invoice = $transfer->invoice;
                $retry = old('_transfer') === $transfer->public_id;
            @endphp
            <article class="fin-panel">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-5">
                    <div>
                        <h2 class="text-base font-semibold">{{ $invoice->student?->full_name }} · {{ $invoice->feeType?->name }}</h2>
                        <a class="text-sm text-emerald-700" href="{{ route('finance.invoices.show', $invoice) }}">{{ $invoice->invoice_number }}</a>
                        {{ $invoice->billing_period ? ' · '.$invoice->billing_period : '' }}
                    </div>
                    <strong class="text-xl">Rp {{ number_format((float) $transfer->amount, 0, ',', '.') }}</strong>
                </div>
                <dl class="grid gap-4 p-5 sm:grid-cols-2">
                    <div><dt class="text-xs text-slate-500">Pengirim · tanggal transfer</dt><dd class="mt-1 font-medium">{{ $transfer->sender_name }} · {{ $transfer->transfer_date->translatedFormat('d M Y') }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Tujuan saat pengiriman bukti</dt><dd class="mt-1 font-medium">{{ $transfer->destination['bank'] }} {{ $transfer->destination['number'] }} · {{ $transfer->destination['holder'] }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Dilaporkan oleh</dt><dd class="mt-1 font-medium">{{ $transfer->submitter?->name }} · {{ $transfer->created_at->timezone($timezone)->translatedFormat('d M Y H:i') }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Referensi dari wali</dt><dd class="mt-1 font-medium">{{ $transfer->sender_reference ?: 'Tidak diisi' }}</dd></div>
                </dl>
                <div class="flex flex-wrap items-center gap-3 px-5 pb-5">
                    <a class="fin-button" href="{{ route('finance.reconciliation.proof', $transfer) }}"><x-icon name="download" /> Unduh bukti</a>
                    @if ($status === 'pending')
                        <span class="text-sm text-slate-600">Sisa tagihan Rp {{ number_format($invoice->remaining_balance, 0, ',', '.') }}</span>
                    @else
                        <span class="text-sm text-slate-600">Diperiksa oleh {{ $transfer->reviewer?->name }} · {{ $transfer->reviewed_at?->timezone($timezone)->translatedFormat('d M Y H:i') }}</span>
                    @endif
                </div>
                @if ($status === 'pending' && $transfer->submitted_by === auth()->id())
                    <p class="bg-amber-50 p-4 text-amber-900">Bukti Anda harus diperiksa oleh petugas lain.</p>
                @elseif ($status === 'pending')
                    <div class="border-t border-slate-100 bg-slate-50">
                        <details @if ($retry && old('decision') === 'approve') open @endif>
                            <summary class="px-5 py-4 font-semibold text-emerald-700">Cocokkan mutasi bank</summary>
                            <form method="POST" action="{{ route('finance.reconciliation.review', $transfer) }}" class="transfer-form !pt-0" onsubmit="return confirm('Dana sudah masuk ke rekening pondok dan data mutasi sesuai? Pembayaran akan dicatat dan kuitansi diterbitkan.')">
                                @csrf
                                <input type="hidden" name="_transfer" value="{{ $transfer->public_id }}">
                                <input type="hidden" name="decision" value="approve">
                                <p class="text-sm text-slate-600">Periksa dana masuk di mutasi rekening pondok. Cocokkan kode bayar, pengirim, dan nominal dengan bukti wali.</p>
                                <div class="fin-pair">
                                    <label>Nominal masuk (Rp)<input type="number" min="1" step="0.01" name="bank_amount" value="{{ $retry ? old('bank_amount') : '' }}" required></label>
                                    <label>Tanggal dana masuk<input type="date" name="bank_date" max="{{ today()->toDateString() }}" value="{{ $retry ? old('bank_date') : '' }}" required></label>
                                </div>
                                <label>Nomor referensi unik dari mutasi bank<input name="reference_number" maxlength="100" value="{{ $retry ? old('reference_number') : '' }}" required></label>
                                <button type="submit" class="fin-button primary">Setujui &amp; terbitkan kuitansi</button>
                            </form>
                        </details>
                        <details class="border-t border-slate-200" @if ($retry && old('decision') === 'reject') open @endif>
                            <summary class="px-5 py-4 font-medium text-rose-700">Tolak bukti</summary>
                            <form method="POST" action="{{ route('finance.reconciliation.review', $transfer) }}" class="transfer-form !pt-0">
                                @csrf
                                <input type="hidden" name="_transfer" value="{{ $transfer->public_id }}">
                                <input type="hidden" name="decision" value="reject">
                                <label>Alasan yang akan dilihat wali<textarea name="reason" required minlength="5" maxlength="500">{{ $retry ? old('reason') : '' }}</textarea></label>
                                <button type="submit" class="fin-button danger">Tolak dan minta perbaikan</button>
                            </form>
                        </details>
                    </div>
                @elseif ($status === 'approved')
                    <p class="bg-slate-50 px-5 py-4">Ref. {{ $transfer->payment->reference_number }} · {{ $transfer->payment->receipt_number }} · {{ $transfer->payment->statusLabel() }}</p>
                @else
                    <p class="bg-rose-50 px-5 py-4 text-rose-800">{{ $transfer->rejection_reason }}</p>
                @endif
            </article>
        @empty
            <div class="fin-panel fin-empty">
                <x-icon name="clipboard-check" />
                <strong>{{ $status === 'pending' ? 'Tidak ada bukti yang menunggu verifikasi' : 'Belum ada riwayat untuk status ini' }}</strong>
            </div>
        @endforelse
        @if ($transfers->hasPages())<div class="mt-5">{{ $transfers->links() }}</div>@endif
    </div>
</x-layouts.app>

<x-layouts.app title="Keuangan Pondok" :breadcrumbs="[['label' => 'Keuangan Pondok']]">
    @php
        $showFees = session('finance_tab') === 'fees' || old('_form') === 'fee';
    @endphp
    <div class="finance" x-data="{ fees: @js($showFees) }">
        <header class="fin-head">
            <h1><span class="hidden lg:inline">Keuangan Pondok</span><span class="lg:hidden">Ringkasan</span></h1>
            <div class="flex flex-wrap gap-2">
                @can('finance.collect_payment')
                    <a href="{{ route('finance.reconciliation.index') }}" class="fin-button"><x-icon name="clipboard-check" /> Rekonsiliasi</a>
                @endcan
                @can('create', \App\Modules\KeuanganPondok\Models\StudentInvoice::class)
                    <button x-show="!fees" type="button" class="fin-button primary" @click="$refs.invoice.showModal()">
                        <x-icon name="plus" /> Buat Tagihan
                    </button>
                @endcan
                @can('create', \App\Modules\KeuanganPondok\Models\FeeType::class)
                    <button x-show="fees" x-cloak type="button" class="fin-button primary" @click="$refs.newFee.showModal()">
                        <x-icon name="plus" /> Tambah Jenis Biaya
                    </button>
                @endcan
            </div>
        </header>

        <dl class="fin-stats fin-panel">
            <div>
                <x-icon name="wallet" />
                <dt>Pemasukan</dt>
                <dd>Rp {{ number_format($summary['total_collected'], 0, ',', '.') }}</dd>
            </div>
            <div>
                <x-icon name="file-text" />
                <dt>Sisa piutang</dt>
                <dd>Rp {{ number_format($summary['total_receivables'], 0, ',', '.') }}</dd>
            </div>
            <div>
                <x-icon name="clock" />
                <dt>Lewat jatuh tempo</dt>
                <dd>{{ $summary['overdue_count'] }} tagihan</dd>
            </div>
        </dl>

        <div class="fin-panel">
            <nav class="fin-nav" aria-label="Data keuangan">
                <button type="button" @click="fees = false" :aria-pressed="!fees">Tagihan santri</button>
                <button type="button" @click="fees = true" :aria-pressed="fees">Jenis biaya <span>{{ $summary['active_fee_types'] }} aktif</span></button>
            </nav>
            <div x-show="!fees" x-cloak>
                <livewire:keuangan-pondok.invoice-directory />
            </div>
            <div x-show="fees" x-cloak>
                @forelse ($feeTypes as $fee)
                    <div class="fin-fee" x-data="{}">
                        <div>
                            <strong>{{ $fee->name }}</strong>
                            <small>{{ $fee->code }} · {{ $fee->educationUnit?->name ?? 'Semua unit' }}</small>
                        </div>
                        <div>Rp {{ number_format((float) $fee->default_amount, 0, ',', '.') }}<small>{{ ucfirst($fee->billing_cycle) }}</small></div>
                        <span class="fin-status" data-state="{{ $fee->is_active ? 'paid' : 'void' }}">{{ $fee->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                        @can('update', $fee)
                            <button type="button" class="fin-button" @click="$refs.editFee.showModal()"><x-icon name="pencil" /> Ubah</button>
                            @include('modules.finance.partials.fee-form', ['item' => $fee])
                        @endcan
                    </div>
                @empty
                    <p class="fin-empty">Belum ada jenis biaya.</p>
                @endforelse
            </div>
        </div>

        @can('create', \App\Modules\KeuanganPondok\Models\FeeType::class)
            @include('modules.finance.partials.fee-form', ['item' => null])
        @endcan
        @can('create', \App\Modules\KeuanganPondok\Models\StudentInvoice::class)
            @include('modules.finance.partials.invoice-form')
        @endcan
    </div>
</x-layouts.app>

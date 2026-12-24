<x-layouts.app title="Aset Pondok" :breadcrumbs="[['label' => 'Master Data'], ['label' => 'Aset Pondok']]">
    <div class="inv">
        <header class="inv-head">
            <h1>Aset Pondok</h1>
            <div class="inv-actions">
                @if ($assets->total())
                    <a class="inv-btn" href="{{ route('assets.export', request()->only('q', 'category', 'condition', 'archived')) }}"><x-icon name="download" /> Ekspor CSV</a>
                @endif
                @can('assets.manage')
                    <a wire:navigate class="inv-btn primary" href="{{ route('assets.create') }}"><x-icon name="plus" /> Tambah Aset</a>
                @endcan
            </div>
        </header>

        <dl class="inv-summary">
            <div><dt><x-icon name="package" /> Jumlah unit</dt><dd>{{ number_format($totals->units ?? 0, 0, ',', '.') }}</dd></div>
            <div><dt><x-icon name="alert-triangle" /> Perlu perhatian</dt><dd>{{ number_format($totals->damaged ?? 0, 0, ',', '.') }} <small>unit</small></dd></div>
            <div><dt><x-icon name="wallet" /> Nilai perolehan</dt>
                <dd>{{ $totals->units && $totals->value_sum === null ? 'Belum tercatat' : 'Rp '.number_format($totals->value_sum ?? 0, 0, ',', '.') }}</dd>
                @if ($totals->unpriced)<small>{{ $totals->unpriced }} unit belum memiliki harga</small>@endif
            </div>
        </dl>

        <section class="inv-panel">
            <nav class="inv-tabs" aria-label="Status aset">
                @foreach ([0 => 'Aset aktif', 1 => 'Arsip'] as $value => $label)
                    <a wire:navigate href="{{ route('assets.index', ['archived' => $value] + request()->only('q', 'category', 'condition')) }}" @if ((bool) $value === $archived) aria-current="page" @endif>{{ $label }}
                        @if ((bool) $value === $archived)<span>{{ $assets->total() }}</span>@endif
                    </a>
                @endforeach
            </nav>
            <form class="inv-tools" method="GET" action="{{ route('assets.index') }}">
                @if ($archived)<input type="hidden" name="archived" value="1">@endif
                <label class="relative">
                    <x-icon name="search" class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-500"/>
                    <input aria-label="Cari kode, nama, lokasi, atau penanggung jawab" type="search" name="q" value="{{ request('q') }}" placeholder="Cari kode, nama, lokasi…" maxlength="150">
                </label>
                <select aria-label="Kategori" name="category">
                    <option value="">Kategori</option>
                    @foreach ($categories as $category)
                        <option @selected(request('category') === $category)>{{ $category }}</option>
                    @endforeach
                </select>
                <select aria-label="Kondisi" name="condition">
                    <option value="">Kondisi</option>
                    @foreach ($conditions as $key => $label)
                        <option value="{{ $key }}" @selected(request('condition') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <button class="inv-btn"><x-icon name="sliders" /> Terapkan</button>
                @if (request()->anyFilled(['q', 'category', 'condition']))
                    <a class="inv-reset" href="{{ route('assets.index', ['archived' => (int) $archived]) }}">Reset</a>
                @endif
            </form>
            @if ($assets->isEmpty())
                <div class="inv-empty">
                    <x-icon name="{{ $archived ? 'archive' : 'package' }}" class="mx-auto mb-3 size-12 rounded-2xl bg-emerald-50 p-3 text-emerald-700" />
                    @if (request()->anyFilled(['q', 'category', 'condition']))
                        <h2>Tidak ada aset yang cocok</h2><p>Coba kata kunci lain atau reset filter.</p>
                    @elseif ($archived)
                        <h2>Arsip masih kosong</h2><p>Aset yang diarsipkan akan muncul di sini.</p>
                    @else
                        <h2>Belum ada aset tercatat</h2>
                        @can('assets.manage')<p>Pilih Tambah Aset untuk mencatat inventaris pertama.</p>@endcan
                    @endif
                </div>
            @else
                <div class="inv-row inv-labels" aria-hidden="true">
                    <span>Nama & kode aset</span><span>Lokasi</span><span>Kondisi</span><span>Jumlah</span><span>Nilai perolehan</span>
                </div>
                @foreach ($assets as $asset)
                    <a wire:navigate class="inv-row inv-item" href="{{ route('assets.show', $asset) }}">
                        <div><strong>{{ $asset->name }}</strong><small>{{ $asset->code }} · {{ $asset->category }}</small></div>
                        <div>{{ $asset->location }}<small>{{ $asset->custodian }}</small></div>
                        <div><span class="inv-tag {{ $asset->condition }}">{{ $conditions[$asset->condition] }}</span></div>
                        <div>{{ number_format($asset->quantity, 0, ',', '.') }} unit</div>
                        <strong>{{ is_null($asset->unit_cost) ? '—' : 'Rp '.number_format($asset->totalCost(), 0, ',', '.') }}</strong>
                        <x-icon name="chevron-right" class="size-4 text-slate-400"/>
                    </a>
                @endforeach
            @endif
            @if ($assets->hasPages())<div class="border-t border-slate-100 p-4">{{ $assets->links() }}</div>@endif
        </section>
    </div>
</x-layouts.app>

@php
    $back = route('assets.index', ['archived' => (int) (bool) $asset->archived_at]);
    $conditions = $asset::CONDITIONS;
@endphp
<x-layouts.app title="Detail Aset" :breadcrumbs="[['label' => 'Aset Pondok', 'url' => $back], ['label' => $asset->code]]">
    <div class="inv">
        <a wire:navigate class="inv-reset mb-4 inline-flex items-center gap-2" href="{{ $back }}"><x-icon name="arrow-left" class="size-4"/> Daftar aset</a>
        <header class="inv-head">
            <div>
                <h1>{{ $asset->name }}</h1>
                <p class="mt-1 text-slate-500">{{ $asset->code }} · {{ $asset->category }} @if ($asset->archived_at) · Diarsipkan {{ $asset->archived_at->format('d/m/Y') }} @endif</p>
            </div>
            @can('assets.manage')
                <div class="inv-actions">
                    @if (!$asset->archived_at)
                        <form method="POST" action="{{ route('assets.archive', $asset) }}" id="asset-archive">
                            @csrf @method('PATCH')
                            <input type="hidden" name="revision" value="{{ $asset->revision }}">
                            <button class="inv-btn" type="button" x-data x-on:click="$dispatch('confirm-action', {title: 'Arsipkan aset?', message: 'Aset ini akan dikeluarkan dari total aset aktif. Anda bisa memulihkannya dari Arsip.', formId: 'asset-archive', confirmLabel: 'Arsipkan'})"><x-icon name="archive"/> Arsipkan</button>
                        </form>
                        <a wire:navigate class="inv-btn primary" href="{{ route('assets.edit', $asset) }}"><x-icon name="pencil"/> Ubah Aset</a>
                    @else
                        <form method="POST" action="{{ route('assets.restore', $asset) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="revision" value="{{ $asset->revision }}">
                            <button class="inv-btn primary"><x-icon name="rotate-ccw"/> Pulihkan Aset</button>
                        </form>
                    @endif
                </div>
            @endcan
        </header>
        <div class="inv-detail">
            <section class="inv-panel p-5">
                <h2>Rincian aset</h2>
                <dl class="inv-fields mt-5">
                    <div><dt>Kondisi</dt><dd><span class="inv-tag {{ $asset->condition }}">{{ $conditions[$asset->condition] }}</span></dd></div>
                    <div><dt>Jumlah</dt><dd>{{ number_format($asset->quantity, 0, ',', '.') }} unit</dd></div>
                    <div><dt>Lokasi</dt><dd>{{ $asset->location }}</dd></div>
                    <div><dt>Penanggung jawab</dt><dd>{{ $asset->custodian ?? '—' }}</dd></div>
                    <div><dt>Tanggal perolehan</dt><dd>{{ $asset->acquired_on?->locale('id')->translatedFormat('d F Y') ?? '—' }}</dd></div>
                    <div><dt>Harga per unit</dt><dd>{{ is_null($asset->unit_cost) ? 'Belum tercatat' : 'Rp '.number_format($asset->unit_cost, 0, ',', '.') }}</dd></div>
                    <div class="col-span-full"><dt>Catatan</dt><dd class="whitespace-pre-wrap">{{ $asset->notes ?? '—' }}</dd></div>
                </dl>
                <div class="inv-amount mt-5">Nilai perolehan<strong>{{ is_null($asset->unit_cost) ? 'Belum tercatat' : 'Rp '.number_format($asset->totalCost(), 0, ',', '.') }}</strong></div>
            </section>
            <section class="inv-panel p-5">
                <h2>Riwayat aset</h2>
                @foreach ($history as $entry)
                    <article class="inv-history">
                        <strong>{{ $entry->description }}</strong>
                        <small>{{ $entry->actor_name ?? 'Sistem' }} · {{ $entry->created_at->locale('id')->translatedFormat('d M Y, H:i') }}</small>
                        @if ($entry->old_values)
                            @foreach (['location' => 'Lokasi', 'condition' => 'Kondisi', 'quantity' => 'Jumlah'] as $key => $label)
                                @if ($entry->old_values[$key] !== $entry->new_values[$key])
                                    <div>{{ $label }} · {{ $key === 'condition' ? $conditions[$entry->old_values[$key]] : $entry->old_values[$key] }} → {{ $key === 'condition' ? $conditions[$entry->new_values[$key]] : $entry->new_values[$key] }}</div>
                                @endif
                            @endforeach
                        @endif
                    </article>
                @endforeach
                {{ $history->links() }}
            </section>
        </div>
    </div>
</x-layouts.app>

@php
    $title = $asset->exists ? 'Ubah Aset' : 'Tambah Aset';
    $back = $asset->exists ? route('assets.show', $asset) : route('assets.index');
@endphp
<x-layouts.app :title="$title" :breadcrumbs="[['label' => 'Aset Pondok', 'url' => route('assets.index')], ['label' => $title]]">
    <div class="inv mx-auto max-w-3xl">
        <header class="inv-head inv-form-heading">
            <h1>{{ $title }}</h1>
            <a wire:navigate href="{{ $back }}" class="inv-reset">Kembali</a>
        </header>
        <form class="inv-panel inv-form" method="POST" action="{{ $asset->exists ? route('assets.update', $asset) : route('assets.store') }}">
            @csrf
            @if ($asset->exists)
                @method('PUT')
                <input type="hidden" name="revision" value="{{ old('revision', $asset->revision) }}">
            @endif
            <x-ui.form-errors />
            <h2>Identitas & penempatan</h2>
            <div class="inv-fields">
                <x-ui.form-field name="name" label="Nama aset" required>
                    <input name="name" id="name" required maxlength="150" placeholder="Misalnya Proyektor Epson" value="{{ old('name', $asset->name) }}">
                </x-ui.form-field>
                <x-ui.form-field name="code" label="Kode aset" :required="$asset->exists">
                    <input name="code" id="code" maxlength="48" @required($asset->exists) placeholder="Otomatis jika dikosongkan" value="{{ old('code', $asset->code) }}">
                </x-ui.form-field>
                <x-ui.form-field name="category" label="Kategori" required>
                    <input list="categories" id="category" name="category" required maxlength="80" placeholder="Pilih atau ketik kategori" value="{{ old('category', $asset->category) }}">
                    <datalist id="categories">@foreach ($categories as $category)<option value="{{ $category }}"></option>@endforeach</datalist>
                </x-ui.form-field>
                <x-ui.form-field name="condition" label="Kondisi" required>
                    <select name="condition" id="condition" required>
                        @foreach ($conditions as $key => $label)
                            <option value="{{ $key }}" @selected(old('condition', $asset->condition) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </x-ui.form-field>
                <x-ui.form-field name="location" label="Lokasi" required>
                    <input name="location" id="location" required maxlength="150" list="locations" placeholder="Misalnya Ruang kelas 7A" value="{{ old('location', $asset->location) }}">
                    <datalist id="locations">@foreach ($locations as $location)<option value="{{ $location }}"></option>@endforeach</datalist>
                </x-ui.form-field>
                <x-ui.form-field name="custodian" label="Penanggung jawab">
                    <input name="custodian" id="custodian" maxlength="120" placeholder="Nama atau bagian" value="{{ old('custodian', $asset->custodian) }}">
                </x-ui.form-field>
            </div>
            <h2>Jumlah & perolehan</h2>
            <p>Gabungkan hanya barang dengan lokasi, kondisi, dan harga satuan yang sama.</p>
            <div x-data="{ qty: @js(old('quantity', $asset->quantity ?? 1)), price: @js(old('unit_cost', $asset->unit_cost ?? '')) }">
                <div class="inv-fields">
                    <x-ui.form-field name="quantity" label="Jumlah unit" required>
                        <input id="quantity" name="quantity" type="number" min="1" max="99999" inputmode="numeric" value="{{ old('quantity', $asset->quantity ?? 1) }}" required x-model="qty">
                    </x-ui.form-field>
                    <x-ui.form-field name="unit_cost" label="Harga per unit (Rp)">
                        <input id="unit_cost" name="unit_cost" type="number" min="0" max="9999999999999" inputmode="numeric" placeholder="Kosongkan jika belum diketahui" value="{{ old('unit_cost', $asset->unit_cost) }}" x-model="price">
                    </x-ui.form-field>
                    <x-ui.form-field name="acquired_on" label="Tanggal perolehan">
                        <input id="acquired_on" name="acquired_on" type="date" max="{{ today()->toDateString() }}" value="{{ old('acquired_on', $asset->acquired_on?->toDateString()) }}">
                    </x-ui.form-field>
                    <div class="inv-amount">Nilai perolehan<strong aria-live="polite" x-text="price !== '' && qty > 0 && price >= 0 ? 'Rp ' + (qty * price).toLocaleString('id-ID') : '—'">—</strong></div>
                </div>
            </div>
            <x-ui.form-field name="notes" label="Catatan">
                <textarea id="notes" name="notes" maxlength="1500" rows="3" placeholder="Nomor seri, sumber perolehan, atau keterangan lain">{{ old('notes', $asset->notes) }}</textarea>
            </x-ui.form-field>
            <footer class="inv-actions justify-end">
                <a wire:navigate class="inv-btn" href="{{ $back }}">Batal</a>
                <button class="inv-btn primary" type="submit">{{ $asset->exists ? 'Simpan Perubahan' : 'Simpan Aset' }}</button>
            </footer>
        </form>
    </div>
</x-layouts.app>

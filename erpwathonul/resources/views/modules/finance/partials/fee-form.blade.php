@php
    $formId = $item?->public_id ?? 'new';
    $reopen = $errors->any() && old('_form') === 'fee' && old('_fee') === $formId;
    $value = fn ($field, $fallback = '') => $reopen ? old($field) : ($item?->{$field} ?? $fallback);
@endphp
<dialog class="fin-dialog" x-ref="{{ $item ? 'editFee' : 'newFee' }}" aria-labelledby="fee-{{ $formId }}" @if ($reopen) x-init="$nextTick(() => $el.showModal())" @endif>
    <form method="POST" action="{{ $item ? route('finance.fee-types.update', $item) : route('finance.fee-types.store') }}">
        @csrf
        @if ($item)
            @method('PUT')
        @endif
        <input type="hidden" name="_form" value="fee">
        <input type="hidden" name="_fee" value="{{ $formId }}">
        <header>
            <h2 id="fee-{{ $formId }}">{{ $item ? 'Ubah' : 'Tambah' }} jenis biaya</h2>
            <button type="button" @click="$el.closest('dialog').close()" aria-label="Tutup"><x-icon name="x" /></button>
        </header>
        @if ($reopen)
            <p role="alert">{{ $errors->first() }}</p>
        @endif
        <label>Nama biaya
            <input name="name" required maxlength="120" placeholder="Contoh Syahriah" value="{{ $value('name') }}">
        </label>
        <div class="fin-pair">
            <label>Kode
                <input name="code" required maxlength="40" placeholder="SYH-26" value="{{ $value('code') }}">
            </label>
            <label>Siklus
                <select name="billing_cycle">
                    @foreach (\App\Modules\KeuanganPondok\Models\FeeType::BILLING_CYCLES as $cycle)
                        <option value="{{ $cycle }}" @selected($value('billing_cycle') === $cycle)>{{ ucfirst($cycle) }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <label>Nominal (Rp)
            <input type="number" name="default_amount" step="0.01" min="0" required value="{{ $value('default_amount') }}">
        </label>
        <label>Unit pendidikan
            <select name="education_unit_id">
                <option value="">Semua unit</option>
                @foreach ($educationUnits as $unit)
                    <option value="{{ $unit->id }}" @selected($value('education_unit_id') == $unit->id)>{{ $unit->name }}</option>
                @endforeach
            </select>
        </label>
        @if ($item)
            <input type="hidden" name="description" value="{{ $item->description }}">
            <label>Status
                <select name="is_active">
                    <option value="1" @selected($value('is_active'))>Aktif</option>
                    <option value="0" @selected(! $value('is_active'))>Nonaktif</option>
                </select>
            </label>
        @endif
        <footer>
            <button type="button" class="fin-button" @click="$el.closest('dialog').close()">Batal</button>
            <button type="submit" class="fin-button primary">Simpan</button>
        </footer>
    </form>
</dialog>

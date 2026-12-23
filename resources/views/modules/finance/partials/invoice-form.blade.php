@php
    $selectedStudent = request()->filled('santri') ? $students->firstWhere('public_id', request('santri')) : null;
    $reopen = $errors->any() && old('_form') === 'invoice';
    $invoiceValue = fn ($field, $default = '') => $reopen ? old($field, $default) : $default;
@endphp
<dialog class="fin-dialog" x-ref="invoice" aria-labelledby="invoice-title" @if ($reopen || ($selectedStudent && !$errors->any())) x-init="$nextTick(() => $el.showModal())" @endif>
    <form method="POST" x-data="{ batch: @js($invoiceValue('_mode') === 'batch') }"
          :action="batch ? @js(route('finance.invoices.generate-batch')) : @js(route('finance.invoices.store'))"
          @submit="if (batch && !confirm('Terbitkan tagihan untuk ' + $refs.unit.selectedOptions[0].text + '?')) $event.preventDefault()">
        @csrf
        <input type="hidden" name="_form" value="invoice">
        <input type="hidden" name="_mode" :value="batch ? 'batch' : 'single'">
        <header>
            <h2 id="invoice-title">Buat tagihan</h2>
            <button type="button" @click="$refs.invoice.close()" aria-label="Tutup"><x-icon name="x" /></button>
        </header>
        @if ($reopen)
            <p role="alert">{{ $errors->first() }}</p>
        @endif
        <div class="fin-mode">
            <button type="button" :aria-pressed="!batch" @click="batch = false">Per santri</button>
            <button type="button" :aria-pressed="batch" @click="batch = true">Massal</button>
        </div>
        <label x-show="!batch">Santri
            <select name="student_id" :disabled="batch" required>
                <option value="">Pilih santri aktif</option>
                @foreach ($students as $student)
                    <option value="{{ $student->id }}" @selected($invoiceValue('student_id', $selectedStudent?->id) == $student->id)>{{ $student->full_name }} · {{ $student->nis }}</option>
                @endforeach
            </select>
        </label>
        <label x-show="batch">Penerima
            <select name="education_unit_id" x-ref="unit" :disabled="!batch">
                <option value="">Semua santri aktif</option>
                @foreach ($educationUnits as $unit)
                    <option value="{{ $unit->id }}" @selected($invoiceValue('education_unit_id') == $unit->id)>Santri aktif di {{ $unit->name }}</option>
                @endforeach
            </select>
        </label>
        <label>Jenis biaya
            <select name="fee_type_id" required>
                <option value="">Pilih jenis biaya</option>
                @foreach ($feeTypes->where('is_active', true) as $fee)
                    <option value="{{ $fee->id }}" @selected($invoiceValue('fee_type_id') == $fee->id)>{{ $fee->name }} · Rp {{ number_format((float) $fee->default_amount, 0, ',', '.') }}</option>
                @endforeach
            </select>
        </label>
        @if (! $summary['active_fee_types'])
            <p>Tambahkan atau aktifkan biaya di tab Jenis biaya terlebih dahulu.</p>
        @endif
        <div class="fin-pair">
            <label>Periode <span x-show="!batch">(opsional)</span>
                <input name="billing_period" maxlength="40" :required="batch" placeholder="{{ now()->format('Y-m') }}" value="{{ $invoiceValue('billing_period') }}">
            </label>
            <label>Jatuh tempo
                <input type="date" name="due_date" value="{{ $invoiceValue('due_date', now()->addDays(14)->toDateString()) }}" required>
            </label>
        </div>
        <details @if ($invoiceValue('discount_amount') || $invoiceValue('discount_note') || $errors->has('discount_amount')) open @endif>
            <summary>Potongan atau beasiswa</summary>
            <label>Potongan per santri (Rp)
                <input type="number" name="discount_amount" step="0.01" min="0" value="{{ $invoiceValue('discount_amount', 0) }}">
            </label>
            <label>Keterangan
                <input name="discount_note" maxlength="200" value="{{ $invoiceValue('discount_note') }}">
            </label>
        </details>
        <footer>
            <button type="button" class="fin-button" @click="$refs.invoice.close()">Batal</button>
            <button type="submit" class="fin-button primary" x-text="batch ? 'Terbitkan massal' : 'Terbitkan tagihan'"></button>
        </footer>
    </form>
</dialog>

<div class="grid min-w-0 grid-cols-1 gap-3" x-data="{ child: @js((string) old('student_id', '')) }">
    <label>{{ $guardian?->students->isNotEmpty() ? 'Tambahkan santri lain' : 'Santri yang diasuh' }}
        <select name="student_id" x-model="child" @required($required)>
            <option value="">{{ $required ? 'Pilih santri' : ($guardian?->students->isNotEmpty() ? 'Tidak menambah santri' : 'Pilih santri berdasarkan nama dan NIS') }}</option>
            @foreach ($availableStudents as $child)
                <option value="{{ $child->id }}" @selected(old('student_id') == $child->id)>{{ $child->full_name }} · NIS {{ $child->nis }}</option>
            @endforeach
        </select>
    </label>
    @if (! $required && ! $guardian?->students->count())
        <p x-show="!child" class="rounded-xl bg-amber-50 p-3 text-sm text-amber-900">
            Jika santri belum dipilih, akun orang tua belum bisa melihat profil anak, rapor, dan tagihan.
        </p>
    @endif
    <fieldset x-show="child" :disabled="!child" x-cloak class="grid min-w-0 grid-cols-1 gap-3">
        <label>Hubungan dengan santri
            <select name="relationship_type" required>
                <option value="">Pilih hubungan</option>
                @foreach (['ayah' => 'Ayah', 'ibu' => 'Ibu', 'wali' => 'Wali lainnya'] as $key => $label)
                    <option value="{{ $key }}" @selected(old('relationship_type') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <div class="flex flex-wrap gap-x-5 gap-y-3">
            <label><input type="checkbox" name="is_primary_contact" value="1" @checked(old('is_primary_contact')) /> Kontak utama</label>
            <label><input type="checkbox" name="is_financial_responsible" value="1" @checked(old('is_financial_responsible')) /> Penanggung biaya</label>
        </div>
    </fieldset>
</div>

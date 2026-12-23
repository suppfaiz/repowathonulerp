@if ($student->guardians->isEmpty())
    <p class="text-xs text-[#64748B]">Belum ada wali yang ditautkan.</p>
@else
    <div class="space-y-3">
        @foreach ($student->guardians as $guardian)
            <div class="student-guardian">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        @can('view', $guardian)
                            <a href="{{ route('master-data.guardians.show', $guardian) }}" class="font-semibold hover:underline">{{ $guardian->full_name }}</a>
                        @else
                            <strong>{{ $guardian->full_name }}</strong>
                        @endcan
                        <div class="text-[#64748B]">
                            {{ ucfirst($guardian->pivot->relationship_type) }} • {{ $guardian->phone }}
                        </div>
                        <div class="mt-1 flex flex-wrap gap-1">
                            @if ($guardian->pivot->is_primary_contact)
                                <x-ui.badge variant="success">Kontak Utama</x-ui.badge>
                            @endif
                            @if ($guardian->pivot->is_financial_responsible)
                                <x-ui.badge variant="primary">Penanggung Biaya</x-ui.badge>
                            @endif
                        </div>
                    </div>

                    @can('manage', \App\Modules\MasterDataSantri\Models\Guardian::class)
                        @if (Route::has('master-data.students.guardians.detach'))
                            <form method="POST" action="{{ route('master-data.students.guardians.detach', [$student, $guardian]) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-medium text-red-700 hover:underline" onclick="return confirm('Lepas tautan wali ini?')">Lepas</button>
                            </form>
                        @endif
                    @endcan
                </div>
            </div>
        @endforeach
    </div>
@endif

@can('manage', \App\Modules\MasterDataSantri\Models\Guardian::class)
    @if (Route::has('master-data.students.guardians.attach') && $availableGuardians->isNotEmpty())
        <details class="student-link" @if ($errors->hasAny(['guardian_id','relationship_type'])) open @endif>
            <summary class="student-btn"><x-icon name="user-plus" /> Tautkan Wali</summary>
            <form method="POST" action="{{ route('master-data.students.guardians.attach', $student) }}" class="mt-4 grid gap-3">
                @csrf
                <label>Wali terdaftar
                    <select name="guardian_id" id="guardian_id" required>
                        <option value="">Pilih wali</option>
                        @foreach ($availableGuardians as $g)
                            <option value="{{ $g->id }}" @selected(old('guardian_id') == $g->id)>{{ $g->full_name }} ({{ $g->phone }})</option>
                        @endforeach
                    </select>
                </label>
                <label>Hubungan
                    <select name="relationship_type" required>
                        @foreach (['ayah' => 'Ayah', 'ibu' => 'Ibu', 'wali' => 'Wali lainnya'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('relationship_type') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label><input type="checkbox" name="is_primary_contact" value="1" @checked(old('is_primary_contact')) /> Kontak utama</label>
                <label><input type="checkbox" name="is_financial_responsible" value="1" @checked(old('is_financial_responsible')) /> Penanggung biaya</label>
                <button type="submit" class="student-btn is-primary">Simpan tautan</button>
            </form>
        </details>
    @elseif ($availableGuardians->isEmpty() && Route::has('master-data.guardians.create'))
        <a class="student-btn mt-4" href="{{ route('master-data.guardians.create') }}"><x-icon name="user-plus" /> Tambah Wali</a>
    @endif
@endcan

@props([
    'student' => null,
    'units',
    'availableUsers',
])

@php
    $isEdit = $student !== null;
@endphp

@if ($errors->any())
    <div class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] p-4 text-sm text-[#991B1B]">
        <p class="font-semibold">Periksa kembali isian formulir:</p>
        <ul class="mt-1 list-disc pl-5 text-xs">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if ($isEdit)
    <input type="hidden" name="expected_updated_at" value="{{ $student->updated_at?->toIso8601String() }}" />
@endif

<div class="space-y-6">
    <x-ui.card title="Identitas & Akademik Dasar" subtitle="Pengenal internal permanen (ULID) dibuat otomatis oleh sistem.">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div>
                <label for="nis" class="mb-1 block text-xs font-medium text-[#111827]">NIS <span class="text-[#DC2626]">*</span></label>
                <input id="nis" name="nis" type="text" required maxlength="40" value="{{ old('nis', $student?->nis) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none" />
            </div>
            <div>
                <label for="nisn" class="mb-1 block text-xs font-medium text-[#111827]">NISN (Opsional)</label>
                <input id="nisn" name="nisn" type="text" maxlength="20" value="{{ old('nisn', $student?->nisn) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none" />
            </div>
            <div>
                <label for="nik" class="mb-1 block text-xs font-medium text-[#111827]">NIK Santri (Opsional)</label>
                <input id="nik" name="nik" type="text" maxlength="30" value="{{ old('nik', $student?->nik) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none" />
            </div>

            <div class="md:col-span-2">
                <label for="full_name" class="mb-1 block text-xs font-medium text-[#111827]">Nama Lengkap <span class="text-[#DC2626]">*</span></label>
                <input id="full_name" name="full_name" type="text" required maxlength="150" value="{{ old('full_name', $student?->full_name) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none" />
            </div>
            <div>
                <label for="nickname" class="mb-1 block text-xs font-medium text-[#111827]">Nama Panggilan</label>
                <input id="nickname" name="nickname" type="text" maxlength="60" value="{{ old('nickname', $student?->nickname) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none" />
            </div>

            <div>
                <label for="gender" class="mb-1 block text-xs font-medium text-[#111827]">Jenis Kelamin <span class="text-[#DC2626]">*</span></label>
                <select id="gender" name="gender" required class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none">
                    <option value="L" @selected(old('gender', $student?->gender) === 'L')>Laki-laki (Putra)</option>
                    <option value="P" @selected(old('gender', $student?->gender) === 'P')>Perempuan (Putri)</option>
                </select>
            </div>
            <div>
                <label for="birth_place" class="mb-1 block text-xs font-medium text-[#111827]">Tempat Lahir</label>
                <input id="birth_place" name="birth_place" type="text" maxlength="100" value="{{ old('birth_place', $student?->birth_place) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none" />
            </div>
            <div>
                <label for="birth_date" class="mb-1 block text-xs font-medium text-[#111827]">Tanggal Lahir <span class="text-[#DC2626]">*</span></label>
                <input id="birth_date" name="birth_date" type="date" required value="{{ old('birth_date', $student?->birth_date?->format('Y-m-d')) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none" />
            </div>

            <div>
                <label for="education_unit_id" class="mb-1 block text-xs font-medium text-[#111827]">Unit Pendidikan <span class="text-[#DC2626]">*</span></label>
                <select id="education_unit_id" name="education_unit_id" required class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none">
                    @foreach ($units as $unit)
                        <option value="{{ $unit->id }}" @selected((int) old('education_unit_id', $student?->education_unit_id) === $unit->id)>
                            {{ $unit->code }} — {{ $unit->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="entry_year" class="mb-1 block text-xs font-medium text-[#111827]">Tahun Masuk <span class="text-[#DC2626]">*</span></label>
                <input id="entry_year" name="entry_year" type="number" required min="1950" max="2100" value="{{ old('entry_year', $student?->entry_year ?? now()->year) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none" />
            </div>
            <div>
                <label for="status" class="mb-1 block text-xs font-medium text-[#111827]">Status Santri <span class="text-[#DC2626]">*</span></label>
                <select id="status" name="status" required class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none">
                    @foreach (\App\Modules\MasterDataSantri\Models\Student::STATUSES as $status)
                        <option value="{{ $status }}" @selected(old('status', $student?->status ?? 'aktif') === $status)>
                            {{ ucfirst($status) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="current_class_label" class="mb-1 block text-xs font-medium text-[#111827]">Penempatan Kelas Saat Ini</label>
                <input id="current_class_label" name="current_class_label" type="text" maxlength="80" value="{{ old('current_class_label', $student?->current_class_label) }}" placeholder="Mis. VII-A" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none" />
            </div>
            <div>
                <label for="current_dormitory_label" class="mb-1 block text-xs font-medium text-[#111827]">Penempatan Asrama / Kamar</label>
                <input id="current_dormitory_label" name="current_dormitory_label" type="text" maxlength="80" value="{{ old('current_dormitory_label', $student?->current_dormitory_label) }}" placeholder="Mis. Al-Fatih 03" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none" />
            </div>
            <div>
                <label for="user_id" class="mb-1 block text-xs font-medium text-[#111827]">Tautan Akun Portal Santri</label>
                <select id="user_id" name="user_id" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none">
                    <option value="">— Belum Ditautkan —</option>
                    @foreach ($availableUsers as $account)
                        <option value="{{ $account->id }}" @selected((int) old('user_id', $student?->user_id) === $account->id)>
                            {{ $account->name }} ({{ $account->username }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
    </x-ui.card>

    <x-ui.card title="Alamat, Kesehatan, & Pendidikan Asal" subtitle="Informasi domisili, kontak, dan riwayat sekolah sebelumnya.">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div class="md:col-span-2">
                <label for="address_line" class="mb-1 block text-xs font-medium text-[#111827]">Alamat Lengkap</label>
                <input id="address_line" name="address_line" type="text" maxlength="255" value="{{ old('address_line', $student?->address_line) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827]" />
            </div>
            <div>
                <label for="rt_rw" class="mb-1 block text-xs font-medium text-[#111827]">RT / RW</label>
                <input id="rt_rw" name="rt_rw" type="text" maxlength="20" value="{{ old('rt_rw', $student?->rt_rw) }}" placeholder="002/005" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827]" />
            </div>
            <div>
                <label for="village" class="mb-1 block text-xs font-medium text-[#111827]">Desa / Kelurahan</label>
                <input id="village" name="village" type="text" maxlength="100" value="{{ old('village', $student?->village) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827]" />
            </div>
            <div>
                <label for="district" class="mb-1 block text-xs font-medium text-[#111827]">Kecamatan</label>
                <input id="district" name="district" type="text" maxlength="100" value="{{ old('district', $student?->district) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827]" />
            </div>
            <div>
                <label for="city" class="mb-1 block text-xs font-medium text-[#111827]">Kabupaten / Kota</label>
                <input id="city" name="city" type="text" maxlength="100" value="{{ old('city', $student?->city) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827]" />
            </div>
            <div>
                <label for="province" class="mb-1 block text-xs font-medium text-[#111827]">Provinsi</label>
                <input id="province" name="province" type="text" maxlength="100" value="{{ old('province', $student?->province) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827]" />
            </div>
            <div>
                <label for="postal_code" class="mb-1 block text-xs font-medium text-[#111827]">Kode Pos</label>
                <input id="postal_code" name="postal_code" type="text" maxlength="10" value="{{ old('postal_code', $student?->postal_code) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827]" />
            </div>
            <div>
                <label for="blood_type" class="mb-1 block text-xs font-medium text-[#111827]">Golongan Darah</label>
                <select id="blood_type" name="blood_type" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827]">
                    <option value="">—</option>
                    @foreach (['A', 'B', 'AB', 'O'] as $blood)
                        <option value="{{ $blood }}" @selected(old('blood_type', $student?->blood_type) === $blood)>{{ $blood }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="previous_school_name" class="mb-1 block text-xs font-medium text-[#111827]">Asal Sekolah / Madrasah</label>
                <input id="previous_school_name" name="previous_school_name" type="text" maxlength="150" value="{{ old('previous_school_name', $student?->previous_school_name) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827]" />
            </div>
            <div>
                <label for="previous_school_year" class="mb-1 block text-xs font-medium text-[#111827]">Tahun Lulus Asal</label>
                <input id="previous_school_year" name="previous_school_year" type="number" min="1950" max="2100" value="{{ old('previous_school_year', $student?->previous_school_year) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827]" />
            </div>
            <div>
                <label for="previous_certificate_number" class="mb-1 block text-xs font-medium text-[#111827]">Nomor Ijazah Sebelumnya</label>
                <input id="previous_certificate_number" name="previous_certificate_number" type="text" maxlength="80" value="{{ old('previous_certificate_number', $student?->previous_certificate_number) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827]" />
            </div>
            <div class="md:col-span-2">
                <label for="health_notes" class="mb-1 block text-xs font-medium text-[#111827]">Catatan Kesehatan / Alergi</label>
                <textarea id="health_notes" name="health_notes" rows="2" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827]">{{ old('health_notes', $student?->health_notes) }}</textarea>
            </div>
            <div>
                <label for="photo" class="mb-1 block text-xs font-medium text-[#111827]">Foto Santri (JPG/PNG/WebP, maks 2MB)</label>
                <input id="photo" name="photo" type="file" accept=".jpg,.jpeg,.png,.webp" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-1.5 text-xs text-[#111827]" />
                @if ($isEdit && $student->photo_path)
                    <label class="mt-2 inline-flex items-center gap-1.5 text-xs text-[#DC2626]">
                        <input type="checkbox" name="remove_photo" value="1" class="rounded border-[#E2E8F0]" />
                        Hapus foto saat ini
                    </label>
                @endif
            </div>
        </div>
    </x-ui.card>
</div>

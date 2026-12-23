@props([
    'staff' => null,
    'units',
    'availableUsers',
])

@php
    $isEdit = $staff !== null;
    $currentCategory = old('personnel_category', $staff?->personnel_category ?? 'guru_ustaz');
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
    <input type="hidden" name="expected_updated_at" value="{{ $staff->updated_at?->toIso8601String() }}" />
@endif

<div class="space-y-6" x-data="{ category: '{{ $currentCategory }}' }">
    <x-ui.card title="Identitas & Kepegawaian Dasar" subtitle="Satu data SDM mendukung peran guru, pegawai, atau rangkap keduanya.">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div>
                <label for="employee_number" class="mb-1 block text-xs font-medium text-[#111827]">NIP / NIY (Opsional)</label>
                <input id="employee_number" name="employee_number" type="text" maxlength="40" value="{{ old('employee_number', $staff?->employee_number) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
            </div>

            <div class="md:col-span-2">
                <label for="full_name" class="mb-1 block text-xs font-medium text-[#111827]">Nama Lengkap (beserta gelar) <span class="text-[#DC2626]">*</span></label>
                <input id="full_name" name="full_name" type="text" required maxlength="150" value="{{ old('full_name', $staff?->full_name) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
            </div>

            <div>
                <label for="gender" class="mb-1 block text-xs font-medium text-[#111827]">Jenis Kelamin <span class="text-[#DC2626]">*</span></label>
                <select id="gender" name="gender" required class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm">
                    <option value="L" @selected(old('gender', $staff?->gender) === 'L')>Laki-laki</option>
                    <option value="P" @selected(old('gender', $staff?->gender) === 'P')>Perempuan</option>
                </select>
            </div>

            <div>
                <label for="personnel_category" class="mb-1 block text-xs font-medium text-[#111827]">Kategori SDM <span class="text-[#DC2626]">*</span></label>
                <select id="personnel_category" name="personnel_category" x-model="category" required class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm">
                    @foreach (\App\Modules\MasterDataPegawai\Models\StaffMember::PERSONNEL_CATEGORIES as $key => $label)
                        <option value="{{ $key }}" @selected($currentCategory === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="employment_status" class="mb-1 block text-xs font-medium text-[#111827]">Status Kepegawaian <span class="text-[#DC2626]">*</span></label>
                <select id="employment_status" name="employment_status" required class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm">
                    @foreach (\App\Modules\MasterDataPegawai\Models\StaffMember::EMPLOYMENT_STATUSES as $key => $label)
                        <option value="{{ $key }}" @selected(old('employment_status', $staff?->employment_status ?? 'tetap') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="nik" class="mb-1 block text-xs font-medium text-[#111827]">NIK</label>
                <input id="nik" name="nik" type="text" maxlength="30" value="{{ old('nik', $staff?->nik) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
            </div>

            <div>
                <label for="birth_place" class="mb-1 block text-xs font-medium text-[#111827]">Tempat Lahir</label>
                <input id="birth_place" name="birth_place" type="text" maxlength="100" value="{{ old('birth_place', $staff?->birth_place) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
            </div>

            <div>
                <label for="birth_date" class="mb-1 block text-xs font-medium text-[#111827]">Tanggal Lahir</label>
                <input id="birth_date" name="birth_date" type="date" value="{{ old('birth_date', $staff?->birth_date?->format('Y-m-d')) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
            </div>

            <div>
                <label for="phone" class="mb-1 block text-xs font-medium text-[#111827]">Nomor Telepon / WhatsApp</label>
                <input id="phone" name="phone" type="text" maxlength="30" value="{{ old('phone', $staff?->phone) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
            </div>

            <div>
                <label for="email" class="mb-1 block text-xs font-medium text-[#111827]">Email</label>
                <input id="email" name="email" type="email" maxlength="190" value="{{ old('email', $staff?->email) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
            </div>

            <div>
                <label for="join_date" class="mb-1 block text-xs font-medium text-[#111827]">Tanggal Mulai Tugas</label>
                <input id="join_date" name="join_date" type="date" value="{{ old('join_date', $staff?->join_date?->format('Y-m-d')) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
            </div>

            <div>
                <label for="last_education" class="mb-1 block text-xs font-medium text-[#111827]">Pendidikan Terakhir</label>
                <input id="last_education" name="last_education" type="text" maxlength="100" value="{{ old('last_education', $staff?->last_education) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
            </div>

            <div>
                <label for="major_field" class="mb-1 block text-xs font-medium text-[#111827]">Jurusan / Konsentrasi Ilmu</label>
                <input id="major_field" name="major_field" type="text" maxlength="120" value="{{ old('major_field', $staff?->major_field) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
            </div>

            <div>
                <label for="user_id" class="mb-1 block text-xs font-medium text-[#111827]">Tautkan Akun Pengguna (Opsional)</label>
                <select id="user_id" name="user_id" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm">
                    <option value="">-- Tidak Ditautkan --</option>
                    @foreach ($availableUsers as $u)
                        <option value="{{ $u->id }}" @selected((string) old('user_id', $staff?->user_id) === (string) $u->id)>
                            {{ $u->name }} ({{ $u->username }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="address" class="mb-1 block text-xs font-medium text-[#111827]">Alamat Lengkap</label>
                <textarea id="address" name="address" rows="2" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm">{{ old('address', $staff?->address) }}</textarea>
            </div>

            <div>
                <label for="photo" class="mb-1 block text-xs font-medium text-[#111827]">Foto Profil Privat (JPG/PNG/WEBP, maks 2 MB)</label>
                <input id="photo" name="photo" type="file" accept=".jpg,.jpeg,.png,.webp" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-1.5 text-xs" />
            </div>
        </div>
    </x-ui.card>

    <div x-show="category === 'guru_ustaz' || category === 'guru_dan_pegawai'" x-cloak>
        <x-ui.card title="Data Tenaga Pendidik (Guru / Ustaz)" subtitle="Diisi untuk kategori Guru/Ustaz maupun Guru & Pegawai (Rangkap).">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label for="primary_education_unit_id" class="mb-1 block text-xs font-medium text-[#111827]">Unit Penugasan Utama</label>
                    <select id="primary_education_unit_id" name="primary_education_unit_id" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm">
                        <option value="">-- Pilih Unit Pendidikan --</option>
                        @foreach ($units as $unit)
                            <option value="{{ $unit->id }}" @selected((string) old('primary_education_unit_id', $staff?->teacher?->primary_education_unit_id) === (string) $unit->id)>
                                {{ $unit->code }} — {{ $unit->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="nuptk" class="mb-1 block text-xs font-medium text-[#111827]">NUPTK</label>
                    <input id="nuptk" name="nuptk" type="text" maxlength="30" value="{{ old('nuptk', $staff?->teacher?->nuptk) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
                </div>

                <div>
                    <label for="teaching_specialty" class="mb-1 block text-xs font-medium text-[#111827]">Bidang Ajar / Kitab / Mapel</label>
                    <input id="teaching_specialty" name="teaching_specialty" type="text" maxlength="150" value="{{ old('teaching_specialty', $staff?->teacher?->teaching_specialty) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
                </div>

                <div>
                    <label for="certification_status" class="mb-1 block text-xs font-medium text-[#111827]">Status Sertifikasi Pendidik</label>
                    <input id="certification_status" name="certification_status" type="text" maxlength="40" value="{{ old('certification_status', $staff?->teacher?->certification_status) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
                </div>

                <div class="md:col-span-2">
                    <label class="inline-flex items-center gap-2 text-xs font-medium text-[#111827]">
                        <input type="checkbox" name="is_tahfidz_mentor" value="1" @checked((bool) old('is_tahfidz_mentor', $staff?->teacher?->is_tahfidz_mentor)) />
                        Pembina / Musyrif Tahfidz Al-Qur'an
                    </label>
                </div>
            </div>
        </x-ui.card>
    </div>

    <div x-show="category === 'pegawai_tendik' || category === 'guru_dan_pegawai'" x-cloak>
        <x-ui.card title="Data Staf / Pegawai Kependidikan" subtitle="Diisi untuk kategori Pegawai/Tendik maupun Guru & Pegawai (Rangkap).">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div>
                    <label for="department" class="mb-1 block text-xs font-medium text-[#111827]">Bagian / Departemen</label>
                    <input id="department" name="department" type="text" maxlength="100" value="{{ old('department', $staff?->employee?->department) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
                </div>

                <div>
                    <label for="position_title" class="mb-1 block text-xs font-medium text-[#111827]">Jabatan Struktural</label>
                    <input id="position_title" name="position_title" type="text" maxlength="120" value="{{ old('position_title', $staff?->employee?->position_title) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
                </div>

                <div>
                    <label for="work_shift" class="mb-1 block text-xs font-medium text-[#111827]">Shift / Jam Kerja</label>
                    <input id="work_shift" name="work_shift" type="text" maxlength="40" value="{{ old('work_shift', $staff?->employee?->work_shift) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
                </div>
            </div>
        </x-ui.card>
    </div>
</div>

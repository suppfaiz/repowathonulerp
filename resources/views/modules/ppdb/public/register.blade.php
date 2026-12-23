<x-layouts.public title="Formulir Pendaftaran PPDB Online" metaDescription="Isi formulir pendaftaran calon santri baru beserta unggah berkas persyaratan.">
    <div class="mx-auto max-w-4xl px-4 py-10 sm:px-6 lg:px-8 space-y-6">
        <div>
            <a href="{{ route('ppdb.public.landing') }}" class="text-xs font-semibold text-[#104c40] hover:underline">&larr; Kembali ke Portal PPDB</a>
            <h1 class="mt-2 font-serif text-3xl font-semibold text-[#104c40]">Formulir Pendaftaran Santri Baru</h1>
            @if ($activeWave)
                <p class="mt-1 text-sm text-[#64748B]">{{ $activeWave->name }} ({{ $activeWave->start_date?->locale('id')->translatedFormat('j M Y') }} – {{ $activeWave->end_date?->locale('id')->translatedFormat('j M Y') }})</p>
            @endif
        </div>

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] p-4 text-sm text-[#991B1B]">
                <p class="font-semibold">Periksa kembali isian berikut dan pilih ulang berkas sebelum mengirim.</p>
                <ul class="mt-1 list-disc pl-5 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @unless ($canRegister)
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-6">
                @include('modules.ppdb.public.unavailable')
                <a class="text-link" href="{{ route('ppdb.public.status') }}">Cek Status Pendaftaran &rarr;</a>
            </div>
        @else
            <form method="POST" action="{{ route('ppdb.public.submit') }}" enctype="multipart/form-data" class="space-y-6 rounded-2xl border border-[#E2E8F0] bg-white p-6">
                @csrf
                <p class="text-sm text-slate-600">Kolom bertanda <span class="text-red-700">*</span> wajib diisi. Siapkan Kartu Keluarga dan Akta Kelahiran.</p>
                <div class="hidden" aria-hidden="true">
                    <label for="website_hp">Website</label>
                    <input type="text" id="website_hp" name="website_hp" value="" tabindex="-1" autocomplete="off" />
                </div>

                <div>
                    <h2 class="text-base font-bold text-[#104c40] border-b border-[#E2E8F0] pb-2">1. Pilihan Satuan Pendidikan &amp; Biodata Calon Santri</h2>
                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="education_unit_id" class="mb-1 block text-xs font-semibold text-[#111827]">Unit Pendidikan Tujuan <span class="text-[#DC2626]">*</span></label>
                            <select id="education_unit_id" name="education_unit_id" required class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm">
                                <option value="">Pilih Unit Pendidikan...</option>
                                @foreach ($educationUnits as $unit)
                                    <option value="{{ $unit->id }}" @selected(old('education_unit_id') == $unit->id)>{{ $unit->name }} ({{ $unit->code }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="full_name" class="mb-1 block text-xs font-semibold text-[#111827]">Nama Lengkap Calon Santri <span class="text-[#DC2626]">*</span></label>
                            <input type="text" id="full_name" name="full_name" value="{{ old('full_name') }}" required maxlength="160" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label for="gender" class="mb-1 block text-xs font-semibold text-[#111827]">Jenis Kelamin <span class="text-[#DC2626]">*</span></label>
                            <select id="gender" name="gender" required class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm">
                                <option value="L" @selected(old('gender') === 'L')>Laki-laki (Putra)</option>
                                <option value="P" @selected(old('gender') === 'P')>Perempuan (Putri)</option>
                            </select>
                        </div>

                        <div>
                            <label for="nik" class="mb-1 block text-xs font-semibold text-[#111827]">NIK Calon Santri (Opsional)</label>
                            <input type="text" id="nik" name="nik" value="{{ old('nik') }}" maxlength="32" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label for="nisn" class="mb-1 block text-xs font-semibold text-[#111827]">NISN (Opsional)</label>
                            <input type="text" id="nisn" name="nisn" value="{{ old('nisn') }}" maxlength="32" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
                        </div>

                        <div>
                            <label for="birth_place" class="mb-1 block text-xs font-semibold text-[#111827]">Tempat Lahir <span class="text-[#DC2626]">*</span></label>
                            <input type="text" id="birth_place" name="birth_place" value="{{ old('birth_place') }}" required maxlength="100" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label for="birth_date" class="mb-1 block text-xs font-semibold text-[#111827]">Tanggal Lahir <span class="text-[#DC2626]">*</span></label>
                            <input type="date" id="birth_date" max="{{ now()->subDay()->toDateString() }}" name="birth_date" value="{{ old('birth_date') }}" required class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
                        </div>

                        <div class="sm:col-span-2">
                            <label for="address_line" class="mb-1 block text-xs font-semibold text-[#111827]">Alamat Lengkap <span class="text-[#DC2626]">*</span></label>
                            <textarea id="address_line" name="address_line" rows="2" required class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm">{{ old('address_line') }}</textarea>
                        </div>

                        <div>
                            <label for="city" class="mb-1 block text-xs font-semibold text-[#111827]">Kota / Kabupaten <span class="text-[#DC2626]">*</span></label>
                            <input type="text" id="city" name="city" value="{{ old('city') }}" required maxlength="100" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label for="province" class="mb-1 block text-xs font-semibold text-[#111827]">Provinsi <span class="text-[#DC2626]">*</span></label>
                            <input type="text" id="province" name="province" value="{{ old('province') }}" required maxlength="100" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
                        </div>

                        <div>
                            <label for="previous_school_name" class="mb-1 block text-xs font-semibold text-[#111827]">Sekolah Asal (Opsional)</label>
                            <input type="text" id="previous_school_name" name="previous_school_name" value="{{ old('previous_school_name') }}" maxlength="160" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label for="previous_school_year" class="mb-1 block text-xs font-semibold text-[#111827]">Tahun Lulus (Opsional)</label>
                            <input type="number" id="previous_school_year" name="previous_school_year" value="{{ old('previous_school_year') }}" min="1990" max="2100" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
                        </div>
                    </div>
                </div>

                <div>
                    <h2 class="text-base font-bold text-[#104c40] border-b border-[#E2E8F0] pb-2">2. Data Orang Tua / Wali Santri</h2>
                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="guardian_name" class="mb-1 block text-xs font-semibold text-[#111827]">Nama Orang Tua / Wali <span class="text-[#DC2626]">*</span></label>
                            <input type="text" id="guardian_name" name="guardian_name" value="{{ old('guardian_name') }}" required maxlength="160" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label for="guardian_relationship" class="mb-1 block text-xs font-semibold text-[#111827]">Hubungan <span class="text-[#DC2626]">*</span></label>
                            <select id="guardian_relationship" name="guardian_relationship" required class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm">
                                <option value="ayah" @selected(old('guardian_relationship') === 'ayah')>Ayah Kandung</option>
                                <option value="ibu" @selected(old('guardian_relationship') === 'ibu')>Ibu Kandung</option>
                                <option value="wali" @selected(old('guardian_relationship') === 'wali')>Wali Keluarga</option>
                                <option value="saudara" @selected(old('guardian_relationship') === 'saudara')>Saudara</option>
                            </select>
                        </div>
                        <div>
                            <label for="guardian_phone" class="mb-1 block text-xs font-semibold text-[#111827]">No. HP / WhatsApp Aktif <span class="text-[#DC2626]">*</span></label>
                            <input type="tel" id="guardian_phone" autocomplete="tel" name="guardian_phone" value="{{ old('guardian_phone') }}" required maxlength="30" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label for="guardian_nik" class="mb-1 block text-xs font-semibold text-[#111827]">NIK Wali (Opsional)</label>
                            <input type="text" id="guardian_nik" name="guardian_nik" value="{{ old('guardian_nik') }}" maxlength="32" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
                        </div>
                    </div>
                </div>

                <div>
                    <h2 class="text-base font-bold text-[#104c40] border-b border-[#E2E8F0] pb-2">3. Unggah Berkas Persyaratan</h2>
                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 text-xs">
                        <div>
                            <label for="documents-kk" class="mb-1 block font-semibold text-[#111827]">Kartu Keluarga (PDF/JPG/PNG/WebP, maks. 5 MB) <span class="text-[#DC2626]">*</span></label>
                            <input type="file" accept="application/pdf,image/jpeg,image/png,image/webp" id="documents-kk" name="documents[kk]" required class="w-full" />
                        </div>
                        <div>
                            <label for="documents-akta_kelahiran" class="mb-1 block font-semibold text-[#111827]">Akta Kelahiran (PDF/JPG/PNG/WebP, maks. 5 MB) <span class="text-[#DC2626]">*</span></label>
                            <input type="file" accept="application/pdf,image/jpeg,image/png,image/webp" id="documents-akta_kelahiran" name="documents[akta_kelahiran]" required class="w-full" />
                        </div>
                        <div>
                            <label for="documents-pas_foto" class="mb-1 block font-semibold text-[#111827]">Pas Foto Santri (JPG/PNG/WebP, maks. 2 MB, opsional)</label>
                            <input type="file" accept="image/jpeg,image/png,image/webp" id="documents-pas_foto" name="documents[pas_foto]" class="w-full" />
                        </div>
                        <div>
                            <label for="documents-ijazah" class="mb-1 block font-semibold text-[#111827]">Ijazah / SKL (PDF/JPG/PNG/WebP, maks. 5 MB, opsional)</label>
                            <input type="file" accept="application/pdf,image/jpeg,image/png,image/webp" id="documents-ijazah" name="documents[ijazah]" class="w-full" />
                        </div>
                    </div>
                </div>

                <div class="flex justify-end pt-2">
                    <button type="submit" class="rounded-lg bg-[#104c40] px-6 py-2.5 text-sm font-semibold text-white hover:bg-[#09392f]">
                        Kirim Pendaftaran PPDB
                    </button>
                </div>
            </form>
        @endunless
    </div>
</x-layouts.public>

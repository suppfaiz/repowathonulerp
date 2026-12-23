@props([
    'guardian' => null,
    'availableUsers',
])

@php $isEdit = $guardian !== null; @endphp

@if ($errors->any())
    <div class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] p-4 text-sm text-[#991B1B]">
        <ul class="list-disc pl-5 text-xs">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if ($isEdit)
    <input type="hidden" name="expected_updated_at" value="{{ $guardian->updated_at?->toIso8601String() }}" />
@endif

<x-ui.card title="Profil Orang Tua / Wali Santri" >
    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <div>
            <label for="full_name" class="mb-1 block text-xs font-medium text-[#111827]">Nama Lengkap <span class="text-[#DC2626]">*</span></label>
            <input id="full_name" name="full_name" type="text" required maxlength="150" value="{{ old('full_name', $guardian?->full_name) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827]" />
        </div>
        <div>
            <label for="nik" class="mb-1 block text-xs font-medium text-[#111827]">NIK KTP</label>
            <input id="nik" name="nik" type="text" maxlength="30" value="{{ old('nik', $guardian?->nik) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827]" />
        </div>
        <div>
            <label for="phone" class="mb-1 block text-xs font-medium text-[#111827]">Nomor HP / WhatsApp <span class="text-[#DC2626]">*</span></label>
            <input id="phone" name="phone" type="text" required maxlength="30" value="{{ old('phone', $guardian?->phone) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827]" />
        </div>
        <div>
            <label for="email" class="mb-1 block text-xs font-medium text-[#111827]">Email</label>
            <input id="email" name="email" type="email" maxlength="190" value="{{ old('email', $guardian?->email) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827]" />
        </div>
        <div>
            <label for="occupation" class="mb-1 block text-xs font-medium text-[#111827]">Pekerjaan</label>
            <input id="occupation" name="occupation" type="text" maxlength="100" value="{{ old('occupation', $guardian?->occupation) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827]" />
        </div>
        <div>
            <label for="education_level" class="mb-1 block text-xs font-medium text-[#111827]">Pendidikan Terakhir</label>
            <input id="education_level" name="education_level" type="text" maxlength="60" value="{{ old('education_level', $guardian?->education_level) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827]" />
        </div>
        <div class="md:col-span-2">
            <label for="address_line" class="mb-1 block text-xs font-medium text-[#111827]">Alamat</label>
            <input id="address_line" name="address_line" type="text" maxlength="255" value="{{ old('address_line', $guardian?->address_line) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827]" />
        </div>
        <div>
            <label for="city" class="mb-1 block text-xs font-medium text-[#111827]">Kabupaten / Kota</label>
            <input id="city" name="city" type="text" maxlength="100" value="{{ old('city', $guardian?->city) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827]" />
        </div>
    </div>
</x-ui.card>

<section class="student-page student-panel student-info">
    <h2><x-icon name="users" /> Akses orang tua ke data santri</h2>
    <div class="student-link !mt-0 grid gap-4 p-5">
        <label>Akun login orang tua
            <select id="user_id" name="user_id">
                <option value="">Tanpa akun login</option>
                @foreach ($availableUsers as $account)
                    <option value="{{ $account->id }}" @selected((int) old('user_id', $guardian?->user_id) === $account->id)>
                        {{ $account->name }} ({{ $account->username }})
                    </option>
                @endforeach
            </select>
        </label>
        @if ($guardian?->students->isNotEmpty())
            <div class="text-sm">
                <p class="mb-2 font-semibold">Santri yang sudah terhubung</p>
                @foreach ($guardian->students as $linked)
                    <p>{{ $linked->full_name }} · NIS {{ $linked->nis }} · {{ ucfirst($linked->pivot->relationship_type) }}</p>
                @endforeach
                <p class="mt-2 text-xs text-slate-600">Jika akun login diganti, akun baru akan mendapat akses ke semua santri di atas.</p>
            </div>
        @endif
        @if ($availableStudents?->isNotEmpty())
            @include('modules.master-data-santri.guardians.partials.child', ['required' => false])
        @elseif (! $guardian?->students->count())
            <p class="text-sm text-amber-800">Belum ada santri yang dapat dipilih. Profil wali dapat disimpan tanpa akses ke data anak.</p>
        @endif
        <label>
            <input type="hidden" name="is_active" value="0" />
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $guardian?->is_active ?? true)) />
            Wali berstatus aktif
        </label>
    </div>
</section>

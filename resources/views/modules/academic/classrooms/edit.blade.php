<x-layouts.app title="Ubah Kelas" :breadcrumbs="[['label' => 'Akademik'], ['label' => 'Kelas & Rombel', 'route' => 'academic.classrooms.index'], ['label' => $classroom->name]]">
    <div class="max-w-3xl space-y-6">
        <div>
            <h1 class="text-xl font-bold text-[#111827]">Ubah Kelas: {{ $classroom->name }}</h1>
            <p class="text-sm text-[#64748B]">{{ $classroom->academicYear?->name }} &bull; {{ $classroom->educationUnit?->name }}</p>
        </div>

        @if ($errors->any())
            <div class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] p-4 text-sm text-[#991B1B]">
                <ul class="list-disc pl-5 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <x-ui.card>
            <form method="POST" action="{{ route('academic.classrooms.update', $classroom) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="expected_updated_at" value="{{ $classroom->updated_at?->toIso8601String() }}" />

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-[#111827]">Kode Kelas <span class="text-[#DC2626]">*</span></label>
                        <input name="code" type="text" required maxlength="40" value="{{ old('code', $classroom->code) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-[#111827]">Nama Kelas <span class="text-[#DC2626]">*</span></label>
                        <input name="name" type="text" required maxlength="100" value="{{ old('name', $classroom->name) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-[#111827]">Tingkat / Marhalah <span class="text-[#DC2626]">*</span></label>
                        <input name="grade_level" type="text" required maxlength="20" value="{{ old('grade_level', $classroom->grade_level) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-[#111827]">Urutan Tingkat <span class="text-[#DC2626]">*</span></label>
                        <input name="grade_order" type="number" required min="1" max="20" value="{{ old('grade_order', $classroom->grade_order) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-[#111827]">Kebijakan Gender <span class="text-[#DC2626]">*</span></label>
                        <select name="gender_policy" required class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm">
                            @foreach ($genderPolicies as $key => $label)
                                <option value="{{ $key }}" @selected(old('gender_policy', $classroom->gender_policy) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-[#111827]">Kapasitas Maksimal <span class="text-[#DC2626]">*</span></label>
                        <input name="capacity" type="number" required min="1" max="200" value="{{ old('capacity', $classroom->capacity) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-[#111827]">Nama Ruang / Gedung</label>
                        <input name="room_name" type="text" maxlength="80" value="{{ old('room_name', $classroom->room_name) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-[#111827]">Wali Kelas (Guru Aktif)</label>
                        <select name="homeroom_teacher_id" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm">
                            <option value="">-- Belum Ditetapkan --</option>
                            @foreach ($eligibleTeachers as $teacher)
                                <option value="{{ $teacher->id }}" @selected((int) old('homeroom_teacher_id', $classroom->homeroom_teacher_id) === $teacher->id)>
                                    {{ $teacher->staffMember?->full_name }} ({{ $teacher->staffMember?->employee_number }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium text-[#111827]">Catatan</label>
                    <textarea name="notes" rows="2" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm">{{ old('notes', $classroom->notes) }}</textarea>
                </div>

                <label class="inline-flex items-center gap-2 text-xs text-[#111827]">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $classroom->is_active)) class="rounded border-[#E2E8F0] text-pondok-900" />
                    Kelas aktif dibuka untuk penempatan santri
                </label>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <x-ui.button href="{{ route('academic.classrooms.show', $classroom) }}" variant="secondary">Batal</x-ui.button>
                    <x-ui.button type="submit" variant="primary">Simpan Perubahan</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>

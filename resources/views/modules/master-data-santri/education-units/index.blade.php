<x-layouts.app title="Unit Pendidikan" :breadcrumbs="[['label' => 'Master Data'], ['label' => 'Unit Pendidikan']]">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#111827]">Unit Pendidikan Pondok</h1>
            <p class="text-sm text-[#64748B]">Referensi satuan pendidikan formal, diniyah, dan program tahfidz untuk data santri dan guru.</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] p-4 text-sm text-[#991B1B]">
            <p class="font-semibold">Terdapat kesalahan input:</p>
            <ul class="mt-1 list-disc pl-5 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        @can('create', \App\Modules\MasterDataSantri\Models\EducationUnit::class)
            <x-ui.card title="Tambah Unit Pendidikan" subtitle="Kode unit digunakan pada impor spreadsheet & pengelompokan jenjang.">
                <form method="POST" action="{{ route('master-data.education-units.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="unit-code" class="mb-1 block text-xs font-medium text-[#111827]">Kode Unit <span class="text-[#DC2626]">*</span></label>
                        <input id="unit-code" name="code" type="text" required maxlength="20" value="{{ old('code') }}" placeholder="Contoh: MTs, MA, MADIN" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none" />
                    </div>
                    <div>
                        <label for="unit-name" class="mb-1 block text-xs font-medium text-[#111827]">Nama Unit <span class="text-[#DC2626]">*</span></label>
                        <input id="unit-name" name="name" type="text" required maxlength="120" value="{{ old('name') }}" placeholder="Madrasah Tsanawiyah" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="unit-category" class="mb-1 block text-xs font-medium text-[#111827]">Kategori</label>
                            <select id="unit-category" name="category" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none">
                                <option value="formal" @selected(old('category') === 'formal')>Formal</option>
                                <option value="diniyah" @selected(old('category') === 'diniyah')>Diniyah</option>
                                <option value="tahfidz" @selected(old('category') === 'tahfidz')>Tahfidz</option>
                            </select>
                        </div>
                        <div>
                            <label for="unit-order" class="mb-1 block text-xs font-medium text-[#111827]">Urutan</label>
                            <input id="unit-order" name="level_order" type="number" min="1" max="9999" value="{{ old('level_order', 100) }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none" />
                        </div>
                    </div>
                    <div>
                        <label for="unit-desc" class="mb-1 block text-xs font-medium text-[#111827]">Keterangan</label>
                        <input id="unit-desc" name="description" type="text" maxlength="255" value="{{ old('description') }}" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#111827] focus:border-pondok-900 focus:outline-none" />
                    </div>
                    <label class="inline-flex items-center gap-2 text-xs text-[#111827]">
                        <input type="checkbox" name="is_active" value="1" checked class="rounded border-[#E2E8F0] text-pondok-900" />
                        Unit aktif untuk pendaftaran & penempatan baru
                    </label>
                    <x-ui.button type="submit" variant="primary" class="w-full justify-center">
                        <x-icon name="plus" class="h-4 w-4" />
                        Simpan Unit Pendidikan
                    </x-ui.button>
                </form>
            </x-ui.card>
        @endcan

        <div class="@can('create', \App\Modules\MasterDataSantri\Models\EducationUnit::class) lg:col-span-2 @else lg:col-span-3 @endcan">
            <x-ui.card title="Daftar Unit Pendidikan" subtitle="Kelola kode, kategori, dan status keaktifan unit.">
                @if ($units->isEmpty())
                    <x-ui.empty-state icon="layers" title="Belum ada unit pendidikan" description="Tambahkan unit formal, diniyah, atau tahfidz terlebih dahulu." />
                @else
                    <div class="divide-y divide-[#E2E8F0]">
                        @foreach ($units as $unit)
                            <div class="py-3 first:pt-0 last:pb-0" x-data="{ editing: false }">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="rounded bg-pondok-100 px-2 py-0.5 font-mono text-xs font-semibold text-pondok-900">{{ $unit->code }}</span>
                                            <span class="font-semibold text-sm text-[#111827]">{{ $unit->name }}</span>
                                            <x-ui.badge variant="neutral">{{ ucfirst($unit->category) }}</x-ui.badge>
                                            <x-ui.badge :variant="$unit->is_active ? 'success' : 'warning'">
                                                {{ $unit->is_active ? 'Aktif' : 'Nonaktif' }}
                                            </x-ui.badge>
                                        </div>
                                        <p class="mt-1 text-xs text-[#64748B]">
                                            {{ $unit->description ?? 'Tanpa keterangan' }} • Urutan: {{ $unit->level_order }} • Santri terdaftar: <strong>{{ $unit->students_count }}</strong>
                                        </p>
                                    </div>

                                    @can('update', $unit)
                                        <x-ui.button type="button" variant="secondary" size="sm" x-on:click="editing = ! editing">
                                            <x-icon name="pencil" class="h-3.5 w-3.5" />
                                            Ubah
                                        </x-ui.button>
                                    @endcan
                                </div>

                                @can('update', $unit)
                                    <form x-show="editing" x-cloak method="POST" action="{{ route('master-data.education-units.update', $unit) }}" class="mt-3 grid grid-cols-1 gap-3 rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] p-3 md:grid-cols-4">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="expected_updated_at" value="{{ $unit->updated_at?->toIso8601String() }}" />
                                        <div>
                                            <label class="mb-1 block text-[11px] font-medium text-[#64748B]">Kode</label>
                                            <input name="code" type="text" required maxlength="20" value="{{ $unit->code }}" class="w-full rounded-lg border border-[#E2E8F0] bg-[#FFFFFF] px-2.5 py-1.5 text-xs" />
                                        </div>
                                        <div class="md:col-span-2">
                                            <label class="mb-1 block text-[11px] font-medium text-[#64748B]">Nama Unit</label>
                                            <input name="name" type="text" required maxlength="120" value="{{ $unit->name }}" class="w-full rounded-lg border border-[#E2E8F0] bg-[#FFFFFF] px-2.5 py-1.5 text-xs" />
                                        </div>
                                        <div>
                                            <label class="mb-1 block text-[11px] font-medium text-[#64748B]">Kategori</label>
                                            <select name="category" class="w-full rounded-lg border border-[#E2E8F0] bg-[#FFFFFF] px-2.5 py-1.5 text-xs">
                                                <option value="formal" @selected($unit->category === 'formal')>Formal</option>
                                                <option value="diniyah" @selected($unit->category === 'diniyah')>Diniyah</option>
                                                <option value="tahfidz" @selected($unit->category === 'tahfidz')>Tahfidz</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="mb-1 block text-[11px] font-medium text-[#64748B]">Urutan</label>
                                            <input name="level_order" type="number" min="1" max="9999" value="{{ $unit->level_order }}" class="w-full rounded-lg border border-[#E2E8F0] bg-[#FFFFFF] px-2.5 py-1.5 text-xs" />
                                        </div>
                                        <div class="md:col-span-2">
                                            <label class="mb-1 block text-[11px] font-medium text-[#64748B]">Keterangan</label>
                                            <input name="description" type="text" maxlength="255" value="{{ $unit->description }}" class="w-full rounded-lg border border-[#E2E8F0] bg-[#FFFFFF] px-2.5 py-1.5 text-xs" />
                                        </div>
                                        <div class="flex items-end justify-between gap-2">
                                            <label class="inline-flex items-center gap-1.5 text-xs text-[#111827]">
                                                <input type="checkbox" name="is_active" value="1" @checked($unit->is_active) class="rounded border-[#E2E8F0] text-pondok-900" />
                                                Aktif
                                            </label>
                                            <x-ui.button type="submit" variant="primary" size="sm">Simpan</x-ui.button>
                                        </div>
                                    </form>
                                @endcan
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-ui.card>
        </div>
    </div>
</x-layouts.app>

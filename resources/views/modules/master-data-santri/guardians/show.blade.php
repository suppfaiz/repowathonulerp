<x-layouts.app :title="'Detail Wali: '.$guardian->full_name" :breadcrumbs="[['label' => 'Master Data'], ['label' => 'Wali Santri', 'url' => route('master-data.guardians.index')], ['label' => $guardian->full_name]]">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#111827]">{{ $guardian->full_name }}</h1>
            <p class="text-sm text-[#64748B]">{{ $guardian->phone }} · Akun login orang tua — {{ $guardian->user ? $guardian->user->name.' ('.$guardian->user->username.')' : 'Belum dipilih' }}</p>
        </div>

        <div class="flex items-center gap-2">
            @can('update', $guardian)
                <a href="{{ route('master-data.guardians.edit', $guardian) }}" class="rounded-lg bg-pondok-900 px-3 py-2 text-xs font-medium text-[#FFFFFF] hover:bg-pondok-950">Edit Wali</a>
            @endcan
            @can('delete', $guardian)
                <form method="POST" action="{{ route('master-data.guardians.destroy', $guardian) }}">
                    @csrf
                    @method('DELETE')
                    <x-ui.button type="submit" variant="danger" size="sm">Arsipkan</x-ui.button>
                </form>
            @endcan
        </div>
    </div>

    <div class="student-page grid grid-cols-1 items-start gap-6 lg:grid-cols-2">
        <x-ui.card title="Informasi Keluarga">
            <dl class="grid grid-cols-2 gap-3 text-sm">
                <div><dt class="text-xs text-[#64748B]">NIK</dt><dd class="font-medium">{{ $guardian->nik ?? '-' }}</dd></div>
                <div><dt class="text-xs text-[#64748B]">Pekerjaan</dt><dd class="font-medium">{{ $guardian->occupation ?? '-' }}</dd></div>
                <div><dt class="text-xs text-[#64748B]">Email</dt><dd class="font-medium">{{ $guardian->email ?? '-' }}</dd></div>
                <div><dt class="text-xs text-[#64748B]">Kota</dt><dd class="font-medium">{{ $guardian->city ?? '-' }}</dd></div>
                <div class="col-span-2"><dt class="text-xs text-[#64748B]">Alamat</dt><dd class="font-medium">{{ $guardian->address_line ?? '-' }}</dd></div>
            </dl>
        </x-ui.card>

        <x-ui.card title="Santri tertaut" :subtitle="$guardian->students->count().' santri terhubung dengan profil wali ini.'">
            @if (! $guardian->is_active)
                <p class="mb-3 text-sm text-amber-800">Profil wali nonaktif. Aktifkan melalui Edit Wali agar data anak muncul di portal.</p>
            @elseif (! $guardian->user)
                <p class="mb-3 text-sm text-amber-800">Pilih akun portal melalui Edit Wali agar orang tua dapat melihat data anak.</p>
            @elseif ($guardian->students->isEmpty())
                <p class="rounded-xl bg-amber-50 p-3 text-sm text-amber-900">Akun {{ $guardian->user->name }} sudah terhubung ke profil wali. Tautkan santri agar data anak dan tagihan muncul di akun tersebut.</p>
            @endif
            @if ($guardian->students->isNotEmpty())
                <div class="divide-y divide-[#E2E8F0] text-sm">
                    @foreach ($guardian->students as $child)
                        <div class="flex items-center justify-between py-2.5 first:pt-0 last:pb-0">
                            <div>
                                <a href="{{ route('master-data.students.show', $child) }}" class="font-semibold text-pondok-900 hover:underline">{{ $child->full_name }}</a>
                                <div class="text-xs text-[#64748B]">NIS {{ $child->nis }} • {{ $child->educationUnit?->code ?? '-' }} • {{ ucfirst($child->pivot->relationship_type) }}</div>
                            </div>
                            <x-ui.badge :variant="$child->status === 'aktif' ? 'success' : 'neutral'">{{ ucfirst($child->status) }}</x-ui.badge>
                        </div>
                    @endforeach
                </div>
            @endif
            @if ($errors->any())
                <p role="alert" class="mt-3 text-sm text-red-700">{{ $errors->first() }}</p>
            @endif
            @if ($availableStudents?->isNotEmpty())
                <details class="student-link" @if ($guardian->students->isEmpty() || $errors->any()) open @endif>
                    <summary class="student-btn"><x-icon name="user-plus" /> Tautkan Santri</summary>
                    <form method="POST" action="{{ route('master-data.guardians.students.attach', $guardian) }}" class="mt-4 grid min-w-0 grid-cols-1 gap-3">
                        @csrf
                        @include('modules.master-data-santri.guardians.partials.child', ['required' => true])
                        <button type="submit" class="student-btn is-primary">Simpan tautan</button>
                    </form>
                </details>
            @elseif ($availableStudents !== null && $guardian->students->isEmpty())
                <p class="mt-3 text-sm text-slate-600">Belum ada data santri yang tersedia.</p>
            @endif
        </x-ui.card>
    </div>
</x-layouts.app>

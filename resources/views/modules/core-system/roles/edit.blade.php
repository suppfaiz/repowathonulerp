@php $title = $role->exists ? 'Kelola izin '.$role->name : 'Tambah Peran'; @endphp
<x-layouts.app :title="$title" :breadcrumbs="[['label' => 'Peran & Hak Akses', 'url' => route('system.roles.index')], ['label' => $title]]">
    <h1 class="text-xl font-bold text-pondok-900">{{ $title }}</h1>
    <x-ui.form-errors />
    <form method="POST" action="{{ $role->exists ? route('system.roles.update', $role) : route('system.roles.store') }}" class="space-y-6">
        @csrf
        @if ($role->exists)
            @method('PUT')
        @endif
        @unless ($role->is_system)
            <x-ui.card title="Data peran">
                <div class="account-form grid gap-4 md:grid-cols-2">
                    <x-ui.form-field name="name" label="Nama peran" required>
                        <input id="name" name="name" required maxlength="120" value="{{ old('name', $role->name) }}">
                    </x-ui.form-field>
                    @unless ($role->exists)
                        <x-ui.form-field name="slug" label="Kode peran" required hint="Gunakan huruf kecil, angka dan tanda hubung. Kode tidak dapat diubah.">
                            <input id="slug" name="slug" required maxlength="80" pattern="[a-z0-9]+(-[a-z0-9]+)*" placeholder="contoh: staf-perpustakaan" value="{{ old('slug') }}">
                        </x-ui.form-field>
                    @endunless
                    <x-ui.form-field name="description" label="Deskripsi">
                        <input id="description" name="description" maxlength="255" value="{{ old('description', $role->description) }}">
                    </x-ui.form-field>
                </div>
            </x-ui.card>
        @endunless

        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($permissionsByModule as $module => $permissions)
                <x-ui.card :title="'Modul: '.ucfirst($module)">
                    <div class="space-y-3">
                        @foreach ($permissions as $permission)
                            <label class="flex items-start gap-3 rounded-lg border border-[#E2E8F0] p-3 hover:bg-[#F8FAFC]">
                                <input
                                    type="checkbox"
                                    name="permissions[]"
                                    value="{{ $permission->id }}"
                                    @checked(in_array($permission->id, (array) old('permissions', session()->hasOldInput() ? [] : $assignedIds)))
                                    class="mt-0.5 rounded border-[#E2E8F0] text-pondok-900 focus:ring-pondok-900"
                                >
                                <div>
                                    <p class="text-sm font-medium text-[#111827]">{{ $permission->name }}</p>
                                    <p class="text-xs text-[#64748B]">{{ $permission->description }}</p>
                                    <code class="text-[11px] text-[#64748B]">{{ $permission->slug }}</code>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </x-ui.card>
            @endforeach
        </div>

        <div class="system-actions">
            <a href="{{ route('system.roles.index') }}" class="rounded-lg border border-[#E2E8F0] bg-[#FFFFFF] px-4 py-2 text-sm font-medium text-[#111827] hover:bg-[#F8FAFC]">
                Kembali
            </a>
            <x-ui.button type="submit">{{ $role->exists ? 'Simpan Matriks Izin' : 'Buat Peran' }}</x-ui.button>
        </div>
    </form>
</x-layouts.app>

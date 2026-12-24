@php
    $creating = $targetUser === null;
    $selected = (array) old('role_ids', session()->hasOldInput('username') ? [] : $assignedRoleIds);
@endphp
<div>
    <h1 class="text-2xl font-bold tracking-tight text-pondok-900">{{ $creating ? 'Buat pengguna baru' : 'Edit pengguna' }}</h1>
    <p class="mt-1 text-sm text-slate-500">Lengkapi data akun dan pilih minimal satu peran.</p>
</div>
<x-ui.form-errors />
<form method="POST" action="{{ $creating ? route('system.users.store') : route('system.users.update', $targetUser) }}"
    autocomplete="off" data-user-account="{{ auth()->user()->username }}" class="account-form space-y-5">
    @csrf
    @unless ($creating)
        @method('PUT')
        <input type="hidden" name="expected_updated_at" value="{{ old('expected_updated_at', $targetUser->updated_at?->toIso8601String()) }}">
    @endunless
    <div class="grid gap-5 xl:grid-cols-2">
        <x-ui.card title="Data akun">
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <x-ui.form-field label="Nama lengkap" name="name" required>
                        <input id="name" name="name" type="text" value="{{ old('name', $targetUser?->name) }}" required maxlength="150" placeholder="Nama lengkap pengguna">
                    </x-ui.form-field>
                </div>
                <div class="sm:col-span-2">
                    <x-ui.form-field label="Username" name="username" required hint="Gunakan huruf, angka, titik, garis bawah, atau tanda hubung.">
                        <input id="username" name="username" type="text" value="{{ old('username', $targetUser?->username) }}" autocomplete="off" autocapitalize="none" spellcheck="false" required maxlength="60" placeholder="Contoh: ahmad.fauzan">
                    </x-ui.form-field>
                </div>
                @php($emailRequired = \App\Modules\CoreSystem\Services\EmailCodeService::enabled())
                <x-ui.form-field label="Email" name="email" :required="$emailRequired">
                    <input id="email" name="email" type="email" @required($emailRequired) maxlength="190" value="{{ old('email', $targetUser?->email) }}" placeholder="{{ $emailRequired ? 'nama@contoh.id' : 'Opsional' }}">
                </x-ui.form-field>
                <x-ui.form-field label="Nomor telepon" name="phone">
                    <input id="phone" name="phone" type="tel" maxlength="30" value="{{ old('phone', $targetUser?->phone) }}" placeholder="Opsional">
                </x-ui.form-field>
                @if ($creating)
                    <x-ui.form-field label="Kata sandi awal" name="password" required>
                        <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required aria-describedby="password-help">
                    </x-ui.form-field>
                    <x-ui.form-field label="Konfirmasi kata sandi" name="password_confirmation" required>
                        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
                    </x-ui.form-field>
                    <p class="-mt-2 text-xs text-slate-500 sm:col-span-2" id="password-help">Minimal 8 karakter, termasuk huruf dan angka.</p>
                    <div class="space-y-3 border-t border-slate-100 pt-4 text-sm sm:col-span-2">
                        @foreach (['is_active' => 'Akun aktif', 'must_change_password' => 'Wajib ganti kata sandi saat login pertama'] as $key => $label)
                            <label class="flex items-center gap-2.5">
                                <input type="hidden" name="{{ $key }}" value="0">
                                <input type="checkbox" name="{{ $key }}" value="1" @checked(old($key, true))>
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                @endif
            </div>
        </x-ui.card>
        <x-ui.card title="Penetapan peran" x-data="{ expanded: false }">
            <x-slot:actions>
                <button type="button" class="text-xs font-medium text-emerald-700" @click="expanded = !expanded" :aria-expanded="expanded"
                    x-text="expanded ? 'Sembunyikan deskripsi' : 'Lihat deskripsi'">Lihat deskripsi</button>
            </x-slot:actions>
            <fieldset id="role_ids" class="grid gap-2 sm:grid-cols-2">
                <legend class="sr-only">Pilih minimal satu peran</legend>
                @foreach ($roles as $role)
                    <label class="account-role">
                        <input type="checkbox" name="role_ids[]" value="{{ $role->id }}" @checked(in_array($role->id, $selected))>
                        <span>{{ $role->name }}
                            <small x-cloak x-show="expanded" class="mt-1 block text-xs font-normal text-slate-600">{{ $role->description }}</small>
                        </span>
                    </label>
                @endforeach
            </fieldset>
            @error('role_ids')
                <p class="mt-3 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </x-ui.card>
    </div>
    <div class="system-actions">
        <span data-roles-count aria-live="polite" class="mr-auto text-xs text-slate-600">{{ count($selected) }} peran dipilih</span>
        <a href="{{ route('system.users.index') }}" class="rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-medium">{{ $creating ? 'Batal' : 'Kembali' }}</a>
        <x-ui.button type="submit">{{ $creating ? 'Buat Pengguna' : 'Simpan Perubahan' }}</x-ui.button>
    </div>
</form>

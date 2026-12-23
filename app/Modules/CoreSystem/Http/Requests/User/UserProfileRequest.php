<?php

namespace App\Modules\CoreSystem\Http\Requests\User;

use App\Modules\CoreSystem\Models\User;
use App\Modules\CoreSystem\Services\EmailCodeService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class UserProfileRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        // Match the canonical values persisted by UserManagementService before checking uniqueness.
        foreach (['username', 'email'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => strtolower(trim($this->input($field)))]);
            }
        }
    }

    public function rules(): array
    {
        $target = $this->route('user');
        $id = $target instanceof User ? $target->id : null;

        return [
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9._-]+$/', Rule::unique('users', 'username')->ignore($id)],
            'email' => [EmailCodeService::enabled() ? 'required' : 'nullable', 'email:rfc', 'max:190', Rule::unique('users', 'email')->ignore($id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'role_ids' => ['required', 'array', 'min:1'],
            'role_ids.*' => ['integer', 'exists:roles,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Isi nama lengkap pengguna.',
            'username.required' => 'Isi username baru.',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
            'username.unique' => 'Username sudah digunakan. Pilih username lain.',
            'email.required' => 'Alamat email wajib diisi untuk verifikasi masuk.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'email.unique' => 'Email sudah digunakan oleh akun lain.',
            'role_ids.required' => 'Pilih minimal satu peran untuk pengguna.',
            'role_ids.*.exists' => 'Peran tidak tersedia. Muat ulang daftar peran.',
            'password.required' => 'Isi kata sandi awal.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
            'password.min' => 'Gunakan minimal 8 karakter untuk kata sandi.',
            'password.letters' => 'Kata sandi harus mengandung huruf.',
            'password.numbers' => 'Kata sandi harus mengandung angka.',
        ];
    }
}

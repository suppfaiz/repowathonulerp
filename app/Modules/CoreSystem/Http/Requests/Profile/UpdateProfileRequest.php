<?php

namespace App\Modules\CoreSystem\Http\Requests\Profile;

use App\Modules\CoreSystem\Services\EmailCodeService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $userId = $this->user()?->id;
        $required = EmailCodeService::enabled();

        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => [$required ? 'required' : 'nullable', 'email:rfc', 'max:190', Rule::unique('users', 'email')->ignore($userId)],
            'current_password' => [
                Rule::excludeIf(! $required || $this->input('email') === $this->user()->email),
                'required', 'string', 'current_password',
            ],
            'phone' => ['nullable', 'string', 'max:30'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Alamat email wajib diisi untuk verifikasi masuk.',
            'current_password.*' => 'Masukkan kata sandi Anda yang benar untuk mengubah alamat email.',
        ];
    }
}

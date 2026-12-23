<?php

namespace App\Modules\MasterDataSantri\Http\Requests\Guardian;

use App\Modules\MasterDataSantri\Models\Guardian;
use App\Modules\MasterDataSantri\Models\StudentGuardian;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGuardianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Guardian::class) ?? false;
    }

    public function messages(): array
    {
        return [
            'relationship_type.required_with' => 'Pilih hubungan wali dengan santri.',
            'student_id.exists' => 'Santri tidak ditemukan atau sudah diarsipkan.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'user_id' => $this->filled('user_id') ? $this->input('user_id') : null,
            'nik' => $this->filled('nik') ? trim((string) $this->input('nik')) : null,
            'email' => $this->filled('email') ? strtolower(trim((string) $this->input('email'))) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:150'],
            'nik' => ['nullable', 'string', 'max:30'],
            'gender' => ['nullable', Rule::in(['L', 'P'])],
            'phone' => ['required', 'string', 'max:30'],
            'alternate_phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:190'],
            'occupation' => ['nullable', 'string', 'max:100'],
            'education_level' => ['nullable', 'string', 'max:60'],
            'monthly_income_range' => ['nullable', 'string', 'max:60'],
            'address_line' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id'), Rule::unique('guardians', 'user_id')],
            'is_active' => ['sometimes', 'boolean'],
            'student_id' => ['nullable', 'integer', Rule::exists('students', 'id')->whereNull('deleted_at')],
            'relationship_type' => ['nullable', 'required_with:student_id', Rule::in(StudentGuardian::RELATIONSHIPS)],
            'is_primary_contact' => ['sometimes', 'boolean'],
            'is_financial_responsible' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}

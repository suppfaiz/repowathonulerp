<?php

namespace App\Modules\MasterDataSantri\Http\Requests\Guardian;

use App\Modules\MasterDataSantri\Models\Guardian;
use App\Modules\MasterDataSantri\Models\StudentGuardian;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AttachStudentGuardianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage', Guardian::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...($this->route('guardian') instanceof Guardian
                ? ['student_id' => ['required', 'integer', Rule::exists('students', 'id')->whereNull('deleted_at')]]
                : ['guardian_id' => ['required', 'integer', Rule::exists('guardians', 'id')->whereNull('deleted_at')]]),
            'relationship_type' => ['required', Rule::in(StudentGuardian::RELATIONSHIPS)],
            'is_primary_contact' => ['sometimes', 'boolean'],
            'is_financial_responsible' => ['sometimes', 'boolean'],
            'lives_with_guardian' => ['sometimes', 'boolean'],
        ];
    }
}

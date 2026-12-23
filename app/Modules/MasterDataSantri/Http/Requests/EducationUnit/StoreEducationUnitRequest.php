<?php

namespace App\Modules\MasterDataSantri\Http\Requests\EducationUnit;

use App\Modules\MasterDataSantri\Models\EducationUnit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEducationUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', EducationUnit::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $this->merge(['code' => trim((string) $this->input('code'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:20', 'alpha_dash', Rule::unique('education_units', 'code')],
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', Rule::in(['formal', 'diniyah', 'tahfidz'])],
            'level_order' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}

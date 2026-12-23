<?php

namespace App\Modules\MasterDataSantri\Http\Requests\EducationUnit;

use App\Modules\MasterDataSantri\Models\EducationUnit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEducationUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        $unit = $this->route('educationUnit');

        return $unit instanceof EducationUnit
            && ($this->user()?->can('update', $unit) ?? false);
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
        /** @var EducationUnit $unit */
        $unit = $this->route('educationUnit');

        return [
            'code' => ['required', 'string', 'max:20', 'alpha_dash', Rule::unique('education_units', 'code')->ignore($unit->id)],
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', Rule::in(['formal', 'diniyah', 'tahfidz'])],
            'level_order' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'expected_updated_at' => ['nullable', 'string'],
        ];
    }
}

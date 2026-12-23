<?php

namespace App\Modules\RaporOnline\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates creation and updates of grading schemes, components, and predicate bands.
 */
class StoreGradingSchemeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('grading-schemes.manage');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $scheme = $this->route('gradingScheme');
        $schemeId = is_object($scheme) ? $scheme->id : null;

        return [
            'education_unit_id' => ['required', 'integer', 'exists:education_units,id'],
            'code' => ['required', 'string', 'max:40', Rule::unique('grading_schemes', 'code')->ignore($schemeId)],
            'name' => ['required', 'string', 'max:120'],
            'track' => ['nullable', 'string', Rule::in(['formal', 'diniyah', 'tahfidz'])],
            'passing_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'expected_updated_at' => ['nullable', 'string'],
            'components' => ['required', 'array', 'min:1'],
            'components.*.code' => ['required', 'string', 'max:30'],
            'components.*.name' => ['required', 'string', 'max:80'],
            'components.*.weight_percent' => ['required', 'integer', 'min:1', 'max:100'],
            'components.*.sort_order' => ['nullable', 'integer', 'min:1', 'max:100'],
            'predicates' => ['required', 'array', 'min:1'],
            'predicates.*.letter' => ['required', 'string', 'max:5'],
            'predicates.*.min_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'predicates.*.max_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'predicates.*.description' => ['required', 'string', 'max:120'],
        ];
    }
}

<?php

namespace App\Modules\ManajemenAkademik\Http\Requests;

use App\Modules\ManajemenAkademik\Models\Curriculum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates creation or updating of a Curriculum master record.
 */
class StoreCurriculumRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('curricula.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Curriculum|null $curriculum */
        $curriculum = $this->route('curriculum');

        return [
            'education_unit_id' => ['required', 'integer', Rule::exists('education_units', 'id')],
            'code' => ['required', 'string', 'max:40', Rule::unique('curricula', 'code')->ignore($curriculum?->id)],
            'name' => ['required', 'string', 'max:120'],
            'track' => ['required', 'string', Rule::in(array_keys(Curriculum::TRACKS))],
            'effective_year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'is_active' => ['sometimes', 'boolean'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }
}

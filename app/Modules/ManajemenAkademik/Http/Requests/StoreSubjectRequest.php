<?php

namespace App\Modules\ManajemenAkademik\Http\Requests;

use App\Modules\ManajemenAkademik\Models\Subject;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates creation of a Subject inside a Curriculum.
 */
class StoreSubjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('subjects.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $curriculumId = $this->input('curriculum_id');

        return [
            'curriculum_id' => ['required', 'integer', Rule::exists('curricula', 'id')->whereNull('deleted_at')],
            'code' => [
                'required',
                'string',
                'max:40',
                Rule::unique('subjects', 'code')->where(fn ($q) => $q->where('curriculum_id', $curriculumId)->whereNull('deleted_at')),
            ],
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', Rule::in(array_keys(Subject::CATEGORIES))],
            'grade_level' => ['nullable', 'string', 'max:20'],
            'weekly_hours' => ['required', 'integer', 'min:1', 'max:30'],
            'is_active' => ['sometimes', 'boolean'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }
}

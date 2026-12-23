<?php

namespace App\Modules\ManajemenAkademik\Http\Requests;

use App\Modules\ManajemenAkademik\Models\Subject;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates updating a Subject with optional optimistic concurrency token.
 */
class UpdateSubjectRequest extends FormRequest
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
        /** @var Subject|null $subject */
        $subject = $this->route('subject');

        return [
            'code' => [
                'required',
                'string',
                'max:40',
                Rule::unique('subjects', 'code')
                    ->where(fn ($q) => $q->where('curriculum_id', $subject?->curriculum_id)->whereNull('deleted_at'))
                    ->ignore($subject?->id),
            ],
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', Rule::in(array_keys(Subject::CATEGORIES))],
            'grade_level' => ['nullable', 'string', 'max:20'],
            'weekly_hours' => ['required', 'integer', 'min:1', 'max:30'],
            'is_active' => ['sometimes', 'boolean'],
            'description' => ['nullable', 'string', 'max:1000'],
            'expected_updated_at' => ['nullable', 'string'],
        ];
    }
}

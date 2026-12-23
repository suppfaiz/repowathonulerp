<?php

namespace App\Modules\ManajemenAkademik\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates mass classroom promotion and retention submissions.
 */
class ProcessPromotionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('progression.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'source_classroom_id' => ['required', 'integer', Rule::exists('classrooms', 'id')->whereNull('deleted_at')],
            'target_classroom_id' => ['nullable', 'integer', Rule::exists('classrooms', 'id')->whereNull('deleted_at')],
            'retained_target_classroom_id' => ['nullable', 'integer', Rule::exists('classrooms', 'id')->whereNull('deleted_at')],
            'promoted_enrollment_ids' => ['nullable', 'array'],
            'promoted_enrollment_ids.*' => ['integer', Rule::exists('student_enrollments', 'id')],
            'retained_enrollment_ids' => ['nullable', 'array'],
            'retained_enrollment_ids.*' => ['integer', Rule::exists('student_enrollments', 'id')],
            'effective_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}

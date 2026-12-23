<?php

namespace App\Modules\ManajemenAkademik\Http\Requests;

use App\Modules\ManajemenAkademik\Models\Semester;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates updating a Semester within its parent AcademicYear.
 */
class UpdateSemesterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('academic-years.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Semester|null $semester */
        $semester = $this->route('semester');

        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('semesters', 'code')->ignore($semester?->id)],
            'name' => ['required', 'string', 'max:100'],
            'term_order' => [
                'required',
                'integer',
                Rule::in([1, 2]),
                Rule::unique('semesters', 'term_order')
                    ->where(fn ($q) => $q->where('academic_year_id', $semester?->academic_year_id)->whereNull('deleted_at'))
                    ->ignore($semester?->id),
            ],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'expected_updated_at' => ['nullable', 'string'],
        ];
    }
}

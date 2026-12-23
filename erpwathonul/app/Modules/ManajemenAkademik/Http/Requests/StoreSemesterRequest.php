<?php

namespace App\Modules\ManajemenAkademik\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates creation of a Semester under an AcademicYear.
 */
class StoreSemesterRequest extends FormRequest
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
        $academicYearId = $this->input('academic_year_id');

        return [
            'academic_year_id' => ['required', 'integer', Rule::exists('academic_years', 'id')->whereNull('deleted_at')],
            'code' => ['required', 'string', 'max:30', Rule::unique('semesters', 'code')],
            'name' => ['required', 'string', 'max:100'],
            'term_order' => [
                'required',
                'integer',
                Rule::in([1, 2]),
                Rule::unique('semesters', 'term_order')->where(fn ($q) => $q->where('academic_year_id', $academicYearId)->whereNull('deleted_at')),
            ],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
        ];
    }
}

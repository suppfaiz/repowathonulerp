<?php

namespace App\Modules\ManajemenAkademik\Http\Requests;

use App\Modules\ManajemenAkademik\Models\Classroom;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates classroom creation bound to an academic year and education unit.
 */
class StoreClassroomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('classrooms.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $yearId = $this->input('academic_year_id');
        $unitId = $this->input('education_unit_id');

        return [
            'academic_year_id' => ['required', 'integer', Rule::exists('academic_years', 'id')->whereNull('deleted_at')],
            'education_unit_id' => ['required', 'integer', Rule::exists('education_units', 'id')],
            'homeroom_teacher_id' => ['nullable', 'integer', Rule::exists('teachers', 'id')],
            'code' => [
                'required',
                'string',
                'max:40',
                Rule::unique('classrooms', 'code')->where(fn ($q) => $q
                    ->where('academic_year_id', $yearId)
                    ->where('education_unit_id', $unitId)
                    ->whereNull('deleted_at')),
            ],
            'name' => ['required', 'string', 'max:100'],
            'grade_level' => ['required', 'string', 'max:20'],
            'grade_order' => ['required', 'integer', 'min:1', 'max:20'],
            'room_name' => ['nullable', 'string', 'max:80'],
            'gender_policy' => ['required', 'string', Rule::in(array_keys(Classroom::GENDER_POLICIES))],
            'capacity' => ['required', 'integer', 'min:1', 'max:200'],
            'is_active' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}

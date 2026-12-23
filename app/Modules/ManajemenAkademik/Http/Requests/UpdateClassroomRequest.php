<?php

namespace App\Modules\ManajemenAkademik\Http\Requests;

use App\Modules\ManajemenAkademik\Models\Classroom;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates classroom update with homeroom teacher assignment and optimistic concurrency check.
 */
class UpdateClassroomRequest extends FormRequest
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
        /** @var Classroom|null $classroom */
        $classroom = $this->route('classroom');

        return [
            'homeroom_teacher_id' => ['nullable', 'integer', Rule::exists('teachers', 'id')],
            'code' => [
                'required',
                'string',
                'max:40',
                Rule::unique('classrooms', 'code')
                    ->where(fn ($q) => $q
                        ->where('academic_year_id', $classroom?->academic_year_id)
                        ->where('education_unit_id', $classroom?->education_unit_id)
                        ->whereNull('deleted_at'))
                    ->ignore($classroom?->id),
            ],
            'name' => ['required', 'string', 'max:100'],
            'grade_level' => ['required', 'string', 'max:20'],
            'grade_order' => ['required', 'integer', 'min:1', 'max:20'],
            'room_name' => ['nullable', 'string', 'max:80'],
            'gender_policy' => ['required', 'string', Rule::in(array_keys(Classroom::GENDER_POLICIES))],
            'capacity' => ['required', 'integer', 'min:1', 'max:200'],
            'is_active' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'expected_updated_at' => ['nullable', 'string'],
        ];
    }
}

<?php

namespace App\Modules\MasterDataSantri\Http\Requests\Student;

use App\Modules\MasterDataSantri\Models\Student;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $student = $this->route('student');

        return $student instanceof Student
            && ($this->user()?->can('update', $student) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nis' => trim((string) $this->input('nis')),
            'nisn' => $this->filled('nisn') ? trim((string) $this->input('nisn')) : null,
            'nik' => $this->filled('nik') ? trim((string) $this->input('nik')) : null,
            'user_id' => $this->filled('user_id') ? $this->input('user_id') : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Student $student */
        $student = $this->route('student');

        return [
            'nis' => ['required', 'string', 'max:40', Rule::unique('students', 'nis')->ignore($student->id)],
            'nisn' => ['nullable', 'string', 'max:20', Rule::unique('students', 'nisn')->ignore($student->id)],
            'nik' => ['nullable', 'string', 'max:30'],
            'full_name' => ['required', 'string', 'max:150'],
            'nickname' => ['nullable', 'string', 'max:60'],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['required', 'date', 'before:today'],
            'child_order' => ['nullable', 'integer', 'min:1', 'max:30'],
            'siblings_count' => ['nullable', 'integer', 'min:0', 'max:30'],
            'blood_type' => ['nullable', Rule::in(['A', 'B', 'AB', 'O'])],
            'health_notes' => ['nullable', 'string', 'max:1000'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:190'],
            'address_line' => ['nullable', 'string', 'max:255'],
            'rt_rw' => ['nullable', 'string', 'max:20'],
            'village' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'previous_school_name' => ['nullable', 'string', 'max:150'],
            'previous_school_year' => ['nullable', 'integer', 'min:1950', 'max:2100'],
            'previous_certificate_number' => ['nullable', 'string', 'max:80'],
            'education_unit_id' => ['required', 'integer', Rule::exists('education_units', 'id')],
            'entry_year' => ['required', 'integer', 'min:1950', 'max:2100'],
            'entry_date' => ['nullable', 'date'],
            'status' => ['required', Rule::in(Student::STATUSES)],
            'current_class_label' => ['nullable', 'string', 'max:80'],
            'current_dormitory_label' => ['nullable', 'string', 'max:80'],
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id'), Rule::unique('students', 'user_id')->ignore($student->id)],
            'notes' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photo' => ['sometimes', 'boolean'],
            'expected_updated_at' => ['nullable', 'string'],
        ];
    }
}

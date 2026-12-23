<?php

namespace App\Modules\AbsensiPerizinan\Http\Requests;

use App\Modules\AbsensiPerizinan\Models\StudentPermission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStudentPermissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('permissions.request') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'permission_type' => ['required', Rule::in(StudentPermission::PERMISSION_TYPES)],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
            'destination' => ['required', 'string', 'max:180'],
            'pickup_person_name' => ['nullable', 'string', 'max:140'],
            'pickup_person_phone' => ['nullable', 'string', 'max:30'],
            'departure_at' => ['required', 'date'],
            'expected_return_at' => ['required', 'date', 'after:departure_at'],
        ];
    }
}

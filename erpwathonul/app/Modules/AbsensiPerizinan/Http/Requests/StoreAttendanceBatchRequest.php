<?php

namespace App\Modules\AbsensiPerizinan\Http\Requests;

use App\Modules\AbsensiPerizinan\Models\StudentAttendance;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAttendanceBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('attendance.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'attendance_date' => ['required', 'date'],
            'session_type' => ['required', Rule::in(StudentAttendance::SESSION_TYPES)],
            'scope_key' => ['required', 'string', 'max:60'],
            'records' => ['required', 'array', 'min:1'],
            'records.*.student_id' => ['required', 'integer', 'exists:students,id'],
            'records.*.status' => ['required', Rule::in(StudentAttendance::STATUSES)],
            'records.*.notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}

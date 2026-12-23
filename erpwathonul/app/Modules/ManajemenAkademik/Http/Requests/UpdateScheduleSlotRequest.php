<?php

namespace App\Modules\ManajemenAkademik\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates updating a lesson schedule slot with optimistic concurrency check.
 */
class UpdateScheduleSlotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('schedules.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'teaching_assignment_id' => ['sometimes', 'integer', Rule::exists('teaching_assignments', 'id')],
            'day_of_week' => ['required', 'integer', 'between:1,7'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'room_label' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:255'],
            'expected_updated_at' => ['nullable', 'string'],
        ];
    }
}

<?php

namespace App\Modules\ManajemenAsrama\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PlaceStudentInDormitoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('dormitories.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'dormitory_room_id' => ['required', 'integer', 'exists:dormitory_rooms,id'],
            'started_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}

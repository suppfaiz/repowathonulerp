<?php

namespace App\Modules\ManajemenAsrama\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDormitoryRoomRequest extends FormRequest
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
            'dormitory_building_id' => ['required', 'integer', 'exists:dormitory_buildings,id'],
            'code' => ['required', 'string', 'max:40', 'unique:dormitory_rooms,code'],
            'name' => ['required', 'string', 'max:120'],
            'floor' => ['nullable', 'string', 'max:20'],
            'capacity' => ['required', 'integer', 'min:1', 'max:500'],
            'musyrif_staff_id' => ['nullable', 'integer', 'exists:staff_members,id'],
            'is_active' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}

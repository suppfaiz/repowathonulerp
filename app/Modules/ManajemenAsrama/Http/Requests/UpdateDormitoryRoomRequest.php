<?php

namespace App\Modules\ManajemenAsrama\Http\Requests;

use App\Modules\ManajemenAsrama\Models\DormitoryRoom;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDormitoryRoomRequest extends FormRequest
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
        /** @var DormitoryRoom|null $room */
        $room = $this->route('dormitoryRoom');
        $activeOccupants = $room ? $room->activePlacements()->count() : 1;

        return [
            'dormitory_building_id' => ['required', 'integer', 'exists:dormitory_buildings,id'],
            'code' => ['required', 'string', 'max:40', Rule::unique('dormitory_rooms', 'code')->ignore($room?->id)],
            'name' => ['required', 'string', 'max:120'],
            'floor' => ['nullable', 'string', 'max:20'],
            'capacity' => ['required', 'integer', 'min:'.max(1, $activeOccupants), 'max:500'],
            'musyrif_staff_id' => ['nullable', 'integer', 'exists:staff_members,id'],
            'is_active' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}

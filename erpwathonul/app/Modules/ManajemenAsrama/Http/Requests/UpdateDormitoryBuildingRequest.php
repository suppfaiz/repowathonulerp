<?php

namespace App\Modules\ManajemenAsrama\Http\Requests;

use App\Modules\ManajemenAsrama\Models\DormitoryBuilding;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDormitoryBuildingRequest extends FormRequest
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
        /** @var DormitoryBuilding|null $building */
        $building = $this->route('dormitoryBuilding');

        return [
            'code' => ['required', 'string', 'max:40', Rule::unique('dormitory_buildings', 'code')->ignore($building?->id)],
            'name' => ['required', 'string', 'max:120'],
            'gender_policy' => ['required', Rule::in(DormitoryBuilding::GENDER_POLICIES)],
            'supervisor_staff_id' => ['nullable', 'integer', 'exists:staff_members,id'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}

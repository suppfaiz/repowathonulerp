<?php

namespace App\Modules\TahfidzKeagamaan\Http\Requests;

use App\Modules\TahfidzKeagamaan\Models\ReligiousActivity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReligiousActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('religious-activities.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'activity_type' => ['required', Rule::in(ReligiousActivity::ACTIVITY_TYPES)],
            'activity_date' => ['required', 'date'],
            'location' => ['nullable', 'string', 'max:120'],
            'education_unit_id' => ['nullable', 'integer', 'exists:education_units,id'],
            'dormitory_building_id' => ['nullable', 'integer', 'exists:dormitory_buildings,id'],
            'participant_count' => ['required', 'integer', 'min:0'],
            'summary' => ['nullable', 'string', 'max:1000'],
        ];
    }
}

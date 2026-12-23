<?php

namespace App\Modules\KeuanganPondok\Http\Requests;

use App\Modules\KeuanganPondok\Models\FeeType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFeeTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('finance.manage_fees') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'education_unit_id' => ['nullable', 'integer', 'exists:education_units,id'],
            'code' => ['required', 'string', 'max:40', 'unique:fee_types,code'],
            'name' => ['required', 'string', 'max:120'],
            'billing_cycle' => ['required', Rule::in(FeeType::BILLING_CYCLES)],
            'default_amount' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}

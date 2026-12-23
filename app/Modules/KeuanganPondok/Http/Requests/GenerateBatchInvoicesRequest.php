<?php

namespace App\Modules\KeuanganPondok\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GenerateBatchInvoicesRequest extends FormRequest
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
            'fee_type_id' => ['required', 'integer', 'exists:fee_types,id'],
            'education_unit_id' => ['nullable', 'integer', 'exists:education_units,id'],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'billing_period' => ['required', 'string', 'max:40'],
            'due_date' => ['required', 'date'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'discount_note' => ['nullable', 'string', 'max:200'],
        ];
    }
}

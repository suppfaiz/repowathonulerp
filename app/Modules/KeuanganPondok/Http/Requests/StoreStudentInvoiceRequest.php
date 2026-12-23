<?php

namespace App\Modules\KeuanganPondok\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreStudentInvoiceRequest extends FormRequest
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
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'fee_type_id' => ['required', 'integer', 'exists:fee_types,id'],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'billing_period' => ['nullable', 'string', 'max:40'],
            'due_date' => ['required', 'date'],
            'gross_amount' => ['nullable', 'numeric', 'min:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'discount_note' => ['nullable', 'string', 'max:200'],
            'external_reference' => ['nullable', 'string', 'max:120', 'unique:student_invoices,external_reference'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}

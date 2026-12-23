<?php

namespace App\Modules\KeuanganPondok\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VoidFinanceRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('finance.void') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'void_reason' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }
}

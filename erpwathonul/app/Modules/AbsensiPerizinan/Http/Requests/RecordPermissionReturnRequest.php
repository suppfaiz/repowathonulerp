<?php

namespace App\Modules\AbsensiPerizinan\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RecordPermissionReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('permissions.approve') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'actual_returned_at' => ['nullable', 'date'],
            'approval_notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}

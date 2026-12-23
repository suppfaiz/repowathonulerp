<?php

namespace App\Modules\PpdbOnline\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates public PPDB status lookup credentials (registration number + tracking PIN).
 */
class CheckPpdbStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'registration_number' => ['required', 'string', 'max:40'],
            'tracking_pin' => ['required', 'string', 'max:20'],
        ];
    }
}

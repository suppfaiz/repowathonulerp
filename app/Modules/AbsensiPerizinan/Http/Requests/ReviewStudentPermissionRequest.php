<?php

namespace App\Modules\AbsensiPerizinan\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReviewStudentPermissionRequest extends FormRequest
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
            'approval_notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}

<?php

namespace App\Modules\MasterDataSantri\Http\Requests\Document;

use App\Modules\MasterDataSantri\Models\PersonDocument;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePersonDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('documents.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'category' => ['required', 'string', Rule::in(array_keys(PersonDocument::CATEGORIES))],
            'title' => ['required', 'string', 'max:180'],
            'document_number' => ['nullable', 'string', 'max:80'],
            'document_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'is_guardian_visible' => ['nullable', 'boolean'],
            'issued_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:issued_at'],
        ];
    }
}

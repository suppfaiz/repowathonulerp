<?php

namespace App\Modules\PpdbOnline\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates replacement PPDB requirement document uploads during revision status.
 */
class ReuploadPpdbDocumentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->session()->has('ppdb_tracked_public_id');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'documents' => ['required', 'array', 'min:1'],
            'documents.kk' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'documents.akta_kelahiran' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'documents.pas_foto' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'documents.ijazah' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'documents.ktp_wali' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}

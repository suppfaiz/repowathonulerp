<?php

namespace App\Modules\WebsiteCms\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates photo gallery uploads and captions managed in the CMS.
 */
class StoreCmsGalleryItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('cms.gallery.manage');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isUpdate = $this->route('cmsGalleryItem') !== null;

        return [
            'title' => ['required', 'string', 'max:160'],
            'category' => ['nullable', 'string', 'max:80'],
            'caption' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'status' => ['required', 'string', Rule::in(['draft', 'published'])],
            'image' => [$isUpdate ? 'nullable' : 'required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'expected_updated_at' => ['nullable', 'string'],
        ];
    }
}

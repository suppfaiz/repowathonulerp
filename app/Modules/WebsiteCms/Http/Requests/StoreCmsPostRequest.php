<?php

namespace App\Modules\WebsiteCms\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates creating and updating CMS news articles and official announcements.
 */
class StoreCmsPostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('cms.posts.manage');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $post = $this->route('cmsPost');
        $postId = is_object($post) ? $post->id : null;

        return [
            'type' => ['required', 'string', Rule::in(['berita', 'pengumuman'])],
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:160', Rule::unique('cms_posts', 'slug')->ignore($postId)],
            'category' => ['nullable', 'string', 'max:80'],
            'summary' => ['nullable', 'string', 'max:1000'],
            'content' => ['required', 'string', 'max:50000'],
            'meta_title' => ['nullable', 'string', 'max:160'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'is_featured' => ['nullable', 'boolean'],
            'status' => ['required', 'string', Rule::in(['draft', 'published', 'archived'])],
            'published_at' => ['nullable', 'date'],
            'cover_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'expected_updated_at' => ['nullable', 'string'],
        ];
    }
}

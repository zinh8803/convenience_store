<?php

declare(strict_types=1);

namespace App\Http\Requests\Cms;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePostRequest extends FormRequest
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
            'post_category_id' => ['nullable', 'integer', 'exists:post_categories,id'],
            'title' => ['sometimes', 'string', 'max:255'],
            'slug' => ['sometimes', 'string', 'max:190', Rule::unique('posts', 'slug')->ignore($this->route()?->parameter('id'))],
            'excerpt' => ['nullable', 'string'],
            'content' => ['sometimes', 'string'],
            'resource_id' => ['nullable', 'prohibits:cover_path', 'integer', 'exists:resources,id'],
            'cover_path' => ['nullable', 'string', 'max:512'],
            'status' => ['sometimes', 'string', 'in:draft,published,archived'],
            'published_at' => ['nullable', 'date'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:320'],
        ];
    }
}

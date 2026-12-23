<?php

declare(strict_types=1);

namespace App\Http\Requests\Cms;

use Illuminate\Foundation\Http\FormRequest;

class StorePostRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:190', 'unique:posts,slug'],
            'excerpt' => ['nullable', 'string'],
            'content' => ['required', 'string'],
            'resource_id' => ['nullable', 'prohibits:cover_path', 'integer', 'exists:resources,id'],
            'cover_path' => ['nullable', 'string', 'max:512'],
            'status' => ['nullable', 'string', 'in:draft,review,published,archived'],
            'published_at' => ['nullable', 'date'],
            'featured_variant_ids' => ['nullable', 'array', 'max:12'],
            'featured_variant_ids.*' => ['integer', 'distinct', 'exists:product_variants,id'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:320'],
        ];
    }
}

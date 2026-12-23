<?php

declare(strict_types=1);

namespace App\Http\Requests\Cms;

use Illuminate\Foundation\Http\FormRequest;

class StoreBannerRequest extends FormRequest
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
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'title' => ['required', 'string', 'max:180'],
            'resource_id' => ['required_without:image_path', 'prohibits:image_path', 'integer', 'exists:resources,id'],
            'image_path' => ['required_without:resource_id', 'string', 'max:512'],
            'target_url' => ['nullable', 'string', 'max:512'],
            'placement' => ['required', 'string', 'max:60'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'status' => ['nullable', 'string', 'in:active,inactive'],
        ];
    }
}

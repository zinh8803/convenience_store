<?php

declare(strict_types=1);

namespace App\Http\Requests\Cms;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBannerRequest extends FormRequest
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
            'title' => ['sometimes', 'string', 'max:180'],
            'resource_id' => ['sometimes', 'required', 'prohibits:image_path', 'integer', 'exists:resources,id'],
            'image_path' => ['sometimes', 'required', 'string', 'max:512'],
            'target_url' => ['nullable', 'string', 'max:512'],
            'placement' => ['sometimes', 'string', 'max:60'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date'],
            'status' => ['sometimes', 'string', 'in:active,inactive'],
        ];
    }
}

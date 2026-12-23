<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCategoryRequest extends FormRequest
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
        $patch = $this->isMethod('PATCH');

        return [
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'name' => [...($patch ? ['sometimes'] : []), 'required', 'string', 'max:150'],
            'slug' => [...($patch ? ['sometimes'] : []), 'required', 'string', 'max:190', Rule::unique('categories', 'slug')->ignore((int) $this->route('id'))],
            'sort_order' => [$patch ? 'sometimes' : 'nullable', 'integer', 'min:0'],
            'status' => [$patch ? 'sometimes' : 'nullable', 'string', 'in:active,inactive'],
        ];
    }
}

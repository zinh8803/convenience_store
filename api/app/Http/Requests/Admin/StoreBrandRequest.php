<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBrandRequest extends FormRequest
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
            'name' => [...($patch ? ['sometimes'] : []), 'required', 'string', 'max:150'],
            'slug' => [...($patch ? ['sometimes'] : []), 'required', 'string', 'max:190', Rule::unique('brands', 'slug')->ignore((int) $this->route('id'))],
            'status' => [$patch ? 'sometimes' : 'nullable', 'string', 'in:active,inactive'],
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SaveBranchDateOverrideRequest extends FormRequest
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
            'date' => ['required', 'date_format:Y-m-d'],
            'is_closed' => ['required', 'boolean'],
            'opening_windows_json' => ['nullable', 'array'],
            'opening_windows_json.*.opens_at' => ['required', 'date_format:H:i:s'],
            'opening_windows_json.*.closes_at' => ['required', 'date_format:H:i:s'],
            'opening_windows_json.*.closes_next_day' => ['sometimes', 'boolean'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreMembershipTierRequest extends FormRequest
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
            'code' => ['required', 'string', 'max:40', 'unique:membership_tiers,code'],
            'name' => ['required', 'string', 'max:80'],
            'rank' => ['required', 'integer', 'min:1', 'unique:membership_tiers,rank'],
            'minimum_qualified_spend' => ['required', 'integer', 'min:0'],
            'status' => ['nullable', 'string', 'in:active,inactive'],
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreCouponRequest extends FormRequest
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
            'promotion_id' => ['required', 'integer', 'exists:promotions,id'],
            'code' => ['required', 'string', 'max:60', 'unique:coupons,code'],
            'usage_limit' => ['nullable', 'integer', 'gt:0'],
            'usage_limit_per_customer' => ['nullable', 'integer', 'gt:0'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'status' => ['nullable', 'string', 'in:active,inactive'],
        ];
    }
}

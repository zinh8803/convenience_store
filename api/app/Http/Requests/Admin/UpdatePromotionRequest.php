<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePromotionRequest extends FormRequest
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
            'name' => ['sometimes', 'string', 'max:180'],
            'type' => ['sometimes', 'string', 'in:order_discount,item_discount,shipping_discount'],
            'discount_type' => ['sometimes', 'string', 'in:percent,fixed'],
            'discount_value' => ['sometimes', 'numeric', 'gt:0'],
            'max_discount' => ['nullable', 'integer', 'min:0'],
            'min_order_amount' => ['nullable', 'integer', 'min:0'],
            'starts_at' => ['sometimes', 'date'],
            'ends_at' => ['sometimes', 'date'],
            'timezone' => ['sometimes', 'string', 'max:64'],
            'priority' => ['sometimes', 'integer'],
            'stacking_group' => ['nullable', 'string', 'max:60'],
            'is_stackable' => ['sometimes', 'boolean'],
            'status' => ['sometimes', 'string', 'in:active,draft,inactive'],
            'branch_ids' => ['nullable', 'array'],
            'branch_ids.*' => ['integer', 'exists:branches,id'],
            'variant_ids' => ['nullable', 'array'],
            'variant_ids.*' => ['integer', 'exists:product_variants,id'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
            'membership_tier_ids' => ['nullable', 'array'],
            'membership_tier_ids.*' => ['integer', 'exists:membership_tiers,id'],
            'time_windows' => ['nullable', 'array'],
        ];
    }
}

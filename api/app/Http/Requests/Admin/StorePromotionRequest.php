<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StorePromotionRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:180'],
            'type' => ['required', 'string', 'in:order_discount,item_discount,shipping_discount'],
            'discount_type' => ['required', 'string', 'in:percent,fixed'],
            'discount_value' => ['required', 'numeric', 'gt:0'],
            'max_discount' => ['nullable', 'integer', 'min:0'],
            'min_order_amount' => ['nullable', 'integer', 'min:0'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'timezone' => ['nullable', 'string', 'max:64'],
            'priority' => ['nullable', 'integer'],
            'stacking_group' => ['nullable', 'string', 'max:60'],
            'is_stackable' => ['nullable', 'boolean'],
            'status' => ['nullable', 'string', 'in:active,draft,inactive'],
            'branch_ids' => ['nullable', 'array'],
            'branch_ids.*' => ['integer', 'exists:branches,id'],
            'variant_ids' => ['nullable', 'array'],
            'variant_ids.*' => ['integer', 'exists:product_variants,id'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
            'membership_tier_ids' => ['nullable', 'array'],
            'membership_tier_ids.*' => ['integer', 'exists:membership_tiers,id'],
            'time_windows' => ['nullable', 'array'],
            'time_windows.*.weekday' => ['required_with:time_windows', 'integer', 'between:1,7'],
            'time_windows.*.starts_at_local' => ['required_with:time_windows', 'date_format:H:i:s'],
            'time_windows.*.ends_at_local' => ['required_with:time_windows', 'date_format:H:i:s'],
            'time_windows.*.ends_next_day' => ['nullable', 'boolean'],
        ];
    }
}

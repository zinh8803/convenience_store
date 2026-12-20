<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Promotion
 */
class PromotionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'name' => $this->name,
            'type' => $this->type,
            'discount_type' => $this->discount_type,
            'discount_value' => (string) $this->discount_value,
            'max_discount_vnd' => $this->max_discount,
            'min_order_amount_vnd' => $this->min_order_amount,
            'starts_at' => $this->starts_at?->toIso8601String(),
            'ends_at' => $this->ends_at?->toIso8601String(),
            'timezone' => $this->timezone,
            'priority' => $this->priority,
            'stacking_group' => $this->stacking_group,
            'is_stackable' => $this->is_stackable,
            'status' => $this->status,
            'time_windows' => $this->whenLoaded('timeWindows'),
            'branches' => $this->whenLoaded('branches'),
            'variants' => $this->whenLoaded('variants'),
            'categories' => $this->whenLoaded('categories'),
            'membership_tiers' => $this->whenLoaded('membershipTiers'),
            'coupons' => $this->whenLoaded('coupons'),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

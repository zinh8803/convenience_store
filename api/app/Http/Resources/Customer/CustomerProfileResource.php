<?php

declare(strict_types=1);

namespace App\Http\Resources\Customer;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Customer
 */
class CustomerProfileResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'user_id' => $this->user_id !== null ? (string) $this->user_id : null,
            'customer_code' => $this->customer_code,
            'full_name' => $this->full_name,
            'phone' => $this->phone,
            'email' => $this->email,
            'birthday' => $this->birthday?->format('Y-m-d'),
            'status' => $this->status,
            'membership' => $this->whenLoaded('membership', fn () => $this->membership ? [
                'qualified_spend_vnd' => $this->membership->qualified_spend,
                'period_start' => $this->membership->period_start?->format('Y-m-d'),
                'period_end' => $this->membership->period_end?->format('Y-m-d'),
                'tier' => $this->membership->relationLoaded('membershipTier') && $this->membership->membershipTier ? [
                    'id' => (string) $this->membership->membershipTier->id,
                    'code' => $this->membership->membershipTier->code,
                    'name' => $this->membership->membershipTier->name,
                    'rank' => $this->membership->membershipTier->rank,
                ] : null,
            ] : null),
            'loyalty' => $this->whenLoaded('loyaltyAccount', fn () => $this->loyaltyAccount ? [
                'points_balance' => $this->loyaltyAccount->points_balance,
                'reserved_points' => $this->loyaltyAccount->reserved_points,
            ] : null),
        ];
    }
}

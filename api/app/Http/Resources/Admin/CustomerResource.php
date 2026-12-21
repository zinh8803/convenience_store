<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Customer
 */
class CustomerResource extends JsonResource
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
            'addresses' => $this->whenLoaded('addresses'),
            'membership' => $this->whenLoaded('membership'),
            'membership_history' => $this->whenLoaded('membershipHistory'),
            'loyalty_account' => $this->whenLoaded('loyaltyAccount'),
            'tags' => $this->whenLoaded('tags'),
            'notes' => $this->whenLoaded('notes'),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'order_number' => $this->order_number,
            'support_requests' => $this->supportRequests,
            'packed_at' => $this->packed_at,
            'branch_id' => (string) $this->branch_id,
            'customer_id' => $this->customer_id !== null ? (string) $this->customer_id : null,
            'cashier_shift_id' => $this->cashier_shift_id,
            'channel' => $this->channel,
            'fulfillment_type' => $this->fulfillment_type,
            'status' => $this->status,
            'currency' => $this->currency,
            'subtotal_vnd' => $this->subtotal,
            'discount_total_vnd' => $this->discount_total,
            'tax_total_vnd' => $this->tax_total,
            'shipping_fee_vnd' => $this->shipping_fee,
            'grand_total_vnd' => $this->grand_total,
            'placed_at' => $this->placed_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'cancel_reason' => $this->cancel_reason,
            'branch' => $this->whenLoaded('branch', fn () => [
                'id' => (string) $this->branch->id,
                'code' => $this->branch->code,
                'name' => $this->branch->name,
            ]),
            'customer' => $this->whenLoaded('customer', fn () => $this->customer ? [
                'id' => (string) $this->customer->id,
                'customer_code' => $this->customer->customer_code,
                'full_name' => $this->customer->full_name,
                'phone' => $this->customer->phone,
            ] : null),
            'items' => $this->whenLoaded('items'),
            'addresses' => $this->whenLoaded('addresses'),
            'adjustments' => $this->whenLoaded('adjustments'),
            'status_history' => $this->whenLoaded('statusHistory'),
            'payments' => $this->whenLoaded('payments'),
            'returns' => $this->whenLoaded('returns'),
            'delivery' => $this->whenLoaded('delivery'),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

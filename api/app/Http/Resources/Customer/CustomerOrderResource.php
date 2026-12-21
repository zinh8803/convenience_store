<?php

declare(strict_types=1);

namespace App\Http\Resources\Customer;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Order
 */
class CustomerOrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $paidAmount = $this->relationLoaded('payments')
            ? (int) $this->payments->where('status', 'succeeded')->sum('amount')
            : 0;

        return [
            'id' => (string) $this->id,
            'number' => $this->order_number,
            'branch_id' => (string) $this->branch_id,
            'channel' => $this->channel,
            'fulfillment_type' => $this->fulfillment_type,
            'state' => $this->status,
            'payment_status' => $paidAmount >= $this->grand_total && $this->grand_total > 0 ? 'paid' : 'unpaid',
            'currency' => $this->currency,
            'subtotal_vnd' => $this->subtotal,
            'discount_total_vnd' => $this->discount_total,
            'tax_total_vnd' => $this->tax_total,
            'shipping_fee_vnd' => $this->shipping_fee,
            'total_vnd' => $this->grand_total,
            'placed_at' => $this->placed_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'cancel_reason' => $this->cancel_reason,
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'id' => (string) $item->id,
                'sku_id' => (string) $item->variant_id,
                'sku' => $item->sku_snapshot,
                'name' => $item->name_snapshot,
                'unit' => $item->unit_snapshot,
                'qty' => (string) $item->quantity,
                'unit_vnd' => $item->unit_price,
                'discount_vnd' => $item->discount_amount,
                'line_total_vnd' => $item->line_total,
            ])),
            'addresses' => $this->whenLoaded('addresses', fn () => $this->addresses->map(fn ($addr) => [
                'type' => $addr->type,
                'recipient_name' => $addr->recipient_name,
                'phone' => $addr->phone,
                'address_snapshot' => $addr->address_snapshot,
            ])),
            'delivery' => $this->whenLoaded('delivery', fn () => $this->delivery ? [
                'id' => (string) $this->delivery->id,
                'status' => $this->delivery->status,
                'delivered_at' => $this->delivery->delivered_at?->toIso8601String(),
            ] : null),
        ];
    }
}

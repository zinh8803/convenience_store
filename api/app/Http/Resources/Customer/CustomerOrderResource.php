<?php

declare(strict_types=1);

namespace App\Http\Resources\Customer;

use App\Http\Controllers\ShipperDeliveryController;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Order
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
            'customer_id' => (string) $this->customer_id,
            'payment_method' => $this->payments->first()?->method,
            'payment_provider' => $this->payments->first()?->provider,
            'points_redeemed' => (int) $this->redeemed_points,
            'number' => $this->order_number,
            'return_cases' => $this->whenLoaded('returns', fn () => $this->returns->map(fn ($case) => $case->only(['return_number', 'reason', 'status']))),
            'support_requests' => $this->supportRequests,
            'packed_at' => $this->packed_at,
            'branch_id' => (string) $this->branch_id,
            'channel' => $this->channel,
            'fulfillment_type' => $this->fulfillment_type,
            'branch_name' => $this->whenLoaded('branch', fn () => $this->branch->name),
            'timeline' => $this->whenLoaded('statusHistory', fn () => $this->statusHistory->map(fn ($entry) => [
                'id' => (string) $entry->id,
                'state' => $entry->to_status,
                'note' => $entry->reason,
                'created_at' => $entry->occurred_at?->toIso8601String(),
            ])),
            'state' => $this->status,
            'refunds' => $this->whenLoaded('payments', fn () => $this->payments->flatMap(fn ($p) => $p->refunds->map(fn ($refund) => $refund->only(['id', 'amount', 'status', 'completed_at'])))->values()),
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
                'note' => $item->note,
                'sku' => $item->sku_snapshot,
                'name' => $item->name_snapshot,
                'unit' => $item->unit_snapshot,
                'allows_fraction' => (bool) $item->variant?->unit?->allows_fraction,
                'returned_qty' => $this->whenLoaded('returns', fn () => $this->returns
                    ->whereNotIn('status', ['rejected', 'cancelled'])->flatMap->items
                    ->where('order_item_id', $item->id)->sum('quantity')),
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
                'delivery_otp' => (($this->delivery->shipper_shift_id && $this->delivery->status === 'picked_up') || $this->delivery->status === 'partner') && $this->customer?->user_id === $request->user()?->id ? ShipperDeliveryController::code($this->delivery) : null,
                'delivered_at' => $this->delivery->delivered_at?->toIso8601String(),
            ] : null),
        ];
    }
}

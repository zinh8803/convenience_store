<?php

declare(strict_types=1);

namespace App\Http\Resources\Customer;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\OrderReturn
 */
class CustomerReturnResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'return_number' => $this->return_number,
            'order_id' => (string) $this->order_id,
            'status' => $this->status,
            'reason' => $this->reason,
            'received_at' => $this->received_at?->toIso8601String(),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'id' => (string) $item->id,
                'order_item_id' => (string) $item->order_item_id,
                'qty' => (string) $item->quantity,
                'condition' => $item->condition,
                'approved_refund_vnd' => $item->approved_refund_amount,
            ])),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin;

use App\Models\OrderReturn;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin OrderReturn
 */
class OrderReturnResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'has_proof' => filled($this->proof_path),
            'refund_amount' => (int) $this->items->sum('approved_refund_amount'),
            'refunded' => $this->refunds->isNotEmpty(),
            'payment_ref' => $this->order->payments->firstWhere('status', 'succeeded')?->id,
            'return_number' => $this->return_number,
            'order_id' => (string) $this->order_id,
            'receiving_branch_id' => (string) $this->receiving_branch_id,
            'status' => $this->status,
            'reason' => $this->reason,
            'received_at' => $this->received_at?->toIso8601String(),
            'order' => $this->whenLoaded('order'),
            'receiving_branch' => $this->whenLoaded('receivingBranch'),
            'items' => $this->whenLoaded('items'),
            'refunds' => $this->whenLoaded('refunds'),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

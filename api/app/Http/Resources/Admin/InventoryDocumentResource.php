<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\InventoryDocument
 */
class InventoryDocumentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'code' => $this->code,
            'type' => $this->type,
            'branch_id' => (string) $this->branch_id,
            'supplier_id' => $this->supplier_id !== null ? (string) $this->supplier_id : null,
            'purchase_order_id' => $this->purchase_order_id !== null ? (string) $this->purchase_order_id : null,
            'stock_transfer_id' => $this->stock_transfer_id !== null ? (string) $this->stock_transfer_id : null,
            'return_id' => $this->return_id !== null ? (string) $this->return_id : null,
            'status' => $this->status,
            'reason' => $this->reason,
            'posted_at' => $this->posted_at?->toIso8601String(),
            'branch' => $this->whenLoaded('branch', fn () => [
                'id' => (string) $this->branch->id,
                'code' => $this->branch->code,
                'name' => $this->branch->name,
            ]),
            'supplier' => $this->whenLoaded('supplier'),
            'items' => $this->whenLoaded('items'),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

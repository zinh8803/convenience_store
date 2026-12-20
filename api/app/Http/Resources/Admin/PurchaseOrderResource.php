<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\PurchaseOrder
 */
class PurchaseOrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'code' => $this->code,
            'branch_id' => (string) $this->branch_id,
            'supplier_id' => (string) $this->supplier_id,
            'status' => $this->status,
            'ordered_at' => $this->ordered_at?->toIso8601String(),
            'expected_at' => $this->expected_at?->toIso8601String(),
            'branch' => $this->whenLoaded('branch'),
            'supplier' => $this->whenLoaded('supplier'),
            'items' => $this->whenLoaded('items'),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\InventoryBalance
 */
class InventoryBalanceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $available = max(0.0, (float) $this->on_hand_qty - (float) $this->reserved_qty);

        return [
            'id' => (string) $this->id,
            'stock_location_id' => (string) $this->stock_location_id,
            'variant_id' => (string) $this->variant_id,
            'on_hand_qty' => (string) $this->on_hand_qty,
            'reserved_qty' => (string) $this->reserved_qty,
            'available_qty' => number_format($available, 3, '.', ''),
            'stock_location' => $this->whenLoaded('stockLocation'),
            'variant' => new ProductVariantResource($this->whenLoaded('variant')),
            'lot_balances' => $this->whenLoaded('lotBalances'),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

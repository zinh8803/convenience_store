<?php

declare(strict_types=1);

namespace App\Http\Resources\Customer;

use App\Models\Cart;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Cart
 */
class CartResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'version' => (int) $this->version,
            'branch_id' => (string) $this->branch_id,
            'status' => $this->status,
            'subtotal_vnd' => (int) ($this->getAttribute('subtotal_vnd') ?? 0),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'id' => (string) $item->id,
                'note' => $item->note ?? '',
                'sku_id' => (string) $item->variant_id,
                'sku' => $item->variant?->sku,
                'name' => $item->variant?->name,
                'unit_name' => $item->variant?->unit?->name,
                'qty' => (string) $item->quantity,
                'unit_vnd' => (int) ($item->getAttribute('unit_price_vnd') ?? $item->variant?->default_price ?? 0),
                'line_subtotal_vnd' => (int) ($item->getAttribute('line_subtotal_vnd') ?? 0),
            ])),
            'expires_at' => $this->expires_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

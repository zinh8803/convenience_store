<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\ProductVariant
 */
class ProductVariantResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'product_id' => (string) $this->product_id,
            'sku' => $this->sku,
            'name' => $this->name,
            'unit_id' => (string) $this->unit_id,
            'default_price_vnd' => $this->default_price,
            'track_lot' => $this->track_lot,
            'track_expiry' => $this->track_expiry,
            'status' => $this->status,
            'unit' => $this->whenLoaded('unit', fn () => [
                'id' => (string) $this->unit->id,
                'code' => $this->unit->code,
                'name' => $this->unit->name,
                'allows_fraction' => $this->unit->allows_fraction,
            ]),
            'barcodes' => $this->whenLoaded('barcodes'),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

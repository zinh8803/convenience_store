<?php

declare(strict_types=1);

namespace App\Http\Resources\Customer;

use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ProductVariant
 */
class StorefrontSkuResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'specifications' => $this->product->specifications,
            'sku' => $this->sku,
            'category_ids' => $this->product->categories->pluck('id')->map(fn ($id) => (string) $id),
            'category_name' => $this->product->categories->pluck('name')->join(', '),
            'brand_name' => $this->product->brand?->name ?? '',
            'barcode' => $this->barcodes->first()?->barcode ?? '',
            'name' => $this->name,
            'price_vnd' => (int) ($this->getAttribute('effective_price_vnd') ?? $this->default_price),
            'default_price_vnd' => (int) $this->default_price,
            'available_qty' => (string) ($this->getAttribute('available_qty') ?? '0.000'),
            'unit' => $this->whenLoaded('unit', fn () => [
                'code' => $this->unit->code,
                'name' => $this->unit->name,
                'allows_fraction' => $this->unit->allows_fraction,
            ]),
            'product' => $this->whenLoaded('product', fn () => [
                'id' => (string) $this->product->id,
                'name' => $this->product->name,
                'slug' => $this->product->slug,
                'description' => $this->product->description,
                'images' => $this->product->relationLoaded('images')
                    ? $this->product->images
                        ->filter(fn ($img) => $img->variant_id === null || (int) $img->variant_id === (int) $this->id)
                        ->values()->map(fn ($img) => [
                            'resource_id' => (string) $img->resource_id,
                            'file_path' => $img->file_path,
                            'alt_text' => $img->alt_text,
                        ])
                    : [],
            ]),
        ];
    }
}

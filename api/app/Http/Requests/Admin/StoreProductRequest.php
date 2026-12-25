<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $variants = $this->input('variants');
        if (! is_array($variants)) {
            return;
        }
        foreach ($variants as $i => $variant) {
            if (is_array($variant) && is_string($variant['sku'] ?? null)) {
                $variants[$i]['sku'] = strtoupper(trim($variant['sku']));
            }
        }
        $this->merge(['variants' => $variants]);
    }

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'name' => ['required', 'string', 'max:180'],
            'slug' => ['required', 'string', 'max:190', 'unique:products,slug'],
            'specifications' => ['nullable', 'array:ingredients,allergens,packaging,storage'],
            'specifications.*' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string'],
            'status' => ['nullable', 'string', 'in:active,draft,inactive'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
            'variants' => ['nullable', 'array'],
            'variants.*.sku' => ['required_with:variants', 'string', 'max:80', 'distinct', 'unique:product_variants,sku'],
            'variants.*.name' => ['required_with:variants', 'string', 'max:180'],
            'variants.*.unit_id' => ['required_with:variants', 'integer', 'exists:units,id'],
            'variants.*.default_price' => ['required_with:variants', 'integer', 'min:0'],
            'variants.*.track_lot' => ['nullable', 'boolean'],
            'variants.*.track_expiry' => ['nullable', 'boolean'],
            'variants.*.status' => ['nullable', 'string', 'in:active,inactive'],
            'variants.*.barcode' => ['nullable', 'string', 'max:100', 'distinct', 'unique:product_barcodes,barcode'],
        ];
    }
}

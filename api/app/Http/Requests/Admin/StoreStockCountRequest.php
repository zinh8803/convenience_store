<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreStockCountRequest extends FormRequest
{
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
            'stock_location_id' => ['required', 'integer', 'exists:stock_locations,id'],
            'started_at' => ['nullable', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'items.*.lot_id' => ['nullable', 'integer', 'exists:inventory_lots,id'],
            'items.*.counted_qty' => ['required', 'numeric', 'min:0', 'decimal:0,3'],
            'items.*.note' => ['nullable', 'string', 'max:255'],
        ];
    }
}

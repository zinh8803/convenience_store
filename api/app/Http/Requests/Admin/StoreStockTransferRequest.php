<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreStockTransferRequest extends FormRequest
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
            'code' => ['nullable', 'string', 'max:50', 'unique:stock_transfers,code'],
            'from_location_id' => ['required', 'integer', 'exists:stock_locations,id'],
            'to_location_id' => ['required', 'integer', 'exists:stock_locations,id', 'different:from_location_id'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'items.*.lot_id' => ['nullable', 'integer', 'exists:inventory_lots,id'],
            'items.*.requested_qty' => ['required', 'numeric', 'decimal:0,3', 'gt:0', 'max:999999999'],
        ];
    }
}

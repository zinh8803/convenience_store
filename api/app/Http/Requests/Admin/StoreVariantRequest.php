<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreVariantRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('sku'))) {
            $this->merge(['sku' => strtoupper(trim($this->input('sku')))]);
        }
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
            'sku' => ['required', 'string', 'max:80', 'unique:product_variants,sku'],
            'name' => ['required', 'string', 'max:180'],
            'unit_id' => ['required', 'integer', 'exists:units,id'],
            'default_price' => ['required', 'integer', 'min:0'],
            'track_lot' => ['required', 'boolean'],
            'track_expiry' => ['required', 'boolean'],
            'status' => ['nullable', 'string', 'in:active,inactive'],
            'barcode' => ['nullable', 'string', 'max:100', 'unique:product_barcodes,barcode'],
        ];
    }
}

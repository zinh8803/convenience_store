<?php

declare(strict_types=1);

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class CartQuoteRequest extends FormRequest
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
            'points' => ['sometimes', 'integer', 'min:0'],
            'otp' => ['nullable', 'string', 'max:12'],
            'version' => ['sometimes', 'integer', 'min:1'],
            'fulfillment_type' => ['nullable', 'string', 'in:delivery,pickup'],
            'address_id' => ['nullable', 'integer', 'exists:customer_addresses,id'],
            'coupon_code' => ['nullable', 'string', 'max:60'],
        ];
    }
}

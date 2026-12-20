<?php

declare(strict_types=1);

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class PlaceOrderRequest extends FormRequest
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
            'cart_id' => ['required', 'integer', 'exists:carts,id'],
            'fulfillment_type' => ['nullable', 'string', 'in:delivery,pickup'],
            'address_id' => ['nullable', 'integer', 'exists:customer_addresses,id'],
            'coupon_code' => ['nullable', 'string', 'max:60'],
            'payment_method' => ['required', 'string', 'in:cod,bank_transfer,gateway'],
            'payment_provider' => ['nullable', 'string', 'max:60'],
            'channel' => ['nullable', 'string', 'in:web,customer_app'],
            'client_order_id' => ['nullable', 'uuid'],
        ];
    }
}

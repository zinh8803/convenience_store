<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreRefundRequest extends FormRequest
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
            'payment_id' => ['required', 'integer', 'exists:payments,id'],
            'return_id' => ['nullable', 'integer', 'exists:returns,id'],
            'amount' => ['required', 'integer', 'gt:0'],
            'reason' => ['required', 'string', 'max:255'],
            'provider_refund_id' => ['nullable', 'string', 'max:190'],
        ];
    }
}

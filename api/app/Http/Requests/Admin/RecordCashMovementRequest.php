<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class RecordCashMovementRequest extends FormRequest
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
            'type' => ['required', 'string', 'in:cash_in,cash_out'],
            'amount' => ['required', 'integer', 'gt:0'],
            'reason' => ['required', 'string', 'max:255'],
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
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
            'identifier' => ['nullable', 'string', 'max:190', 'required_without_all:email,phone'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:32'],
            'otp' => ['nullable', 'string', 'digits:6'],
            'password' => ['required', 'string', 'max:128'],
            'client_type' => ['nullable', 'string', 'in:pos,web,customer_app,shipper_app'],
            'device_name' => ['nullable', 'string', 'max:150'],
        ];
    }
}

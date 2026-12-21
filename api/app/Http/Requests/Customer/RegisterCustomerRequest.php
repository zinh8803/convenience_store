<?php

declare(strict_types=1);

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class RegisterCustomerRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:190', 'unique:users,email', 'required_without:phone'],
            'phone' => ['nullable', 'string', 'max:32', 'unique:users,phone', 'required_without:email'],
            'password' => ['required', 'string', 'min:8', 'max:128'],
            'birthday' => ['nullable', 'date'],
            'client_type' => ['nullable', 'string', 'in:web,customer_app'],
            'device_name' => ['nullable', 'string', 'max:150'],
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreUserRequest extends FormRequest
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
            'password' => ['nullable', 'string', 'min:8', 'max:128'],
            'status' => ['nullable', 'string', 'in:active,locked,disabled'],
            'global_role_ids' => ['nullable', 'array'],
            'global_role_ids.*' => ['integer', 'exists:roles,id'],
        ];
    }
}

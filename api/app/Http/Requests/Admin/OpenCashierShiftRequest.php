<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class OpenCashierShiftRequest extends FormRequest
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
            'pos_terminal_id' => ['required', 'integer', 'exists:pos_terminals,id'],
            'cashier_branch_user_id' => ['required', 'integer', 'exists:branch_users,id'],
            'opening_cash' => ['required', 'integer', 'min:0'],
        ];
    }
}

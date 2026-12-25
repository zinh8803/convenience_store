<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreCodSettlementRequest extends FormRequest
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
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'shipper_branch_user_id' => ['required', 'integer', 'exists:branch_users,id'],
            'received_amount' => ['required', 'integer', 'min:0'],
            'cod_collection_ids' => ['required', 'array', 'min:1'],
            'cod_collection_ids.*' => ['integer', 'exists:cod_collections,id'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}

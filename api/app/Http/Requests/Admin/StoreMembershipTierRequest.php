<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Http\Requests\MasterCodeRequest;

use Illuminate\Validation\Rule;

class StoreMembershipTierRequest extends MasterCodeRequest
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
        $patch = $this->isMethod('PATCH');

        return [
            'code' => [...($patch ? ['sometimes'] : []), 'required', 'string', 'max:40', $this->uniqueCode('membership_tiers')],
            'name' => [...($patch ? ['sometimes'] : []), 'required', 'string', 'max:80'],
            'rank' => [...($patch ? ['sometimes'] : []), 'required', 'integer', 'min:1', Rule::unique('membership_tiers', 'rank')->ignore((int) $this->route('id'))],
            'minimum_qualified_spend' => [...($patch ? ['sometimes'] : []), 'required', 'integer', 'min:0'],
            'status' => [$patch ? 'sometimes' : 'nullable', 'string', 'in:active,inactive'],
        ];
    }
}

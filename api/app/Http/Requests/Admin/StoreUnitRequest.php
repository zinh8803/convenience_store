<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Http\Requests\MasterCodeRequest;

class StoreUnitRequest extends MasterCodeRequest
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
            'code' => [...($patch ? ['sometimes'] : []), 'required', 'string', 'max:30', $this->uniqueCode('units')],
            'name' => [...($patch ? ['sometimes'] : []), 'required', 'string', 'max:80'],
            'allows_fraction' => [...($patch ? ['sometimes'] : []), 'required', 'boolean'],
        ];
    }
}

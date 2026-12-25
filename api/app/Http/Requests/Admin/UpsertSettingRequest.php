<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpsertSettingRequest extends FormRequest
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
        if ($this->input('key') === 'checkout.policy') {
            return ['key' => ['required', 'string'], 'value' => ['required', 'array:areas,paused,radius_km'], 'value.paused' => ['required', 'boolean'],
                'value.areas' => ['sometimes', 'array'], 'value.areas.*' => ['string', 'max:255'], 'value.radius_km' => ['nullable', 'numeric', 'gt:0']];
        }
        if ($this->input('key') === 'delivery.flat_fee_vnd') {
            return ['key' => ['required', 'string'], 'value' => ['required', 'integer', 'min:0']];
        }

        return [
            'key' => ['required', 'string', 'max:120'],
            'value' => ['present'],
        ];
    }
}

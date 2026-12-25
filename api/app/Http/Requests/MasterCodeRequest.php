<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

abstract class MasterCodeRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => strtolower(trim($this->input('code')))]);
        }
    }

    // Older catalog records can contain uppercase codes even on case-sensitive databases.
    protected function uniqueCode(string $table): \Closure
    {
        return function ($attribute, $value, $fail) use ($table) {
            if (is_string($value) && DB::table($table)
                ->whereRaw('LOWER(code) = ?', [$value])
                ->where('id', '!=', (int) $this->route('id'))->exists()) {
                $fail('Mã này đã được sử dụng.');
            }
        };
    }
}

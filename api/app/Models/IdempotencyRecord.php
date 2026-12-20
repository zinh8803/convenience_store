<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IdempotencyRecord extends Model
{
    protected $table = 'idempotency_records';

    protected $fillable = [
        'scope_key',
        'operation',
        'idempotency_key',
        'request_hash',
        'status',
        'response_status',
        'response_body',
        'resource_id',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'response_status' => 'integer',
            'response_body' => 'array',
            'resource_id' => 'integer',
            'expires_at' => 'datetime',
        ];
    }
}

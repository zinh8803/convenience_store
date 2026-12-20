<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoyaltyEntry extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'loyalty_entries';

    protected $fillable = [
        'loyalty_account_id',
        'order_id',
        'refund_id',
        'type',
        'points_delta',
        'operation_key',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'points_delta' => 'integer',
            'occurred_at' => 'datetime',
        ];
    }

    public function loyaltyAccount(): BelongsTo
    {
        return $this->belongsTo(LoyaltyAccount::class, 'loyalty_account_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function refund(): BelongsTo
    {
        return $this->belongsTo(Refund::class, 'refund_id');
    }
}

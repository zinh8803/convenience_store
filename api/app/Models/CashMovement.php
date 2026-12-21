<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashMovement extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'cash_movements';

    protected $fillable = [
        'cashier_shift_id',
        'type',
        'amount_signed',
        'payment_id',
        'refund_id',
        'cod_settlement_id',
        'reason',
        'created_by',
        'operation_key',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_signed' => 'integer',
            'occurred_at' => 'datetime',
        ];
    }

    public function cashierShift(): BelongsTo
    {
        return $this->belongsTo(CashierShift::class, 'cashier_shift_id');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class, 'payment_id');
    }

    public function refund(): BelongsTo
    {
        return $this->belongsTo(Refund::class, 'refund_id');
    }

    public function codSettlement(): BelongsTo
    {
        return $this->belongsTo(CodSettlement::class, 'cod_settlement_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

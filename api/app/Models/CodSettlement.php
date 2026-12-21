<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CodSettlement extends Model
{
    protected $table = 'cod_settlements';

    protected $fillable = [
        'branch_id',
        'shipper_branch_user_id',
        'status',
        'expected_amount',
        'received_amount',
        'difference_amount',
        'received_by',
        'settled_at',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'expected_amount' => 'integer',
            'received_amount' => 'integer',
            'difference_amount' => 'integer',
            'settled_at' => 'datetime',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function shipperBranchUser(): BelongsTo
    {
        return $this->belongsTo(BranchUser::class, 'shipper_branch_user_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(CodSettlementItem::class, 'cod_settlement_id');
    }

    public function cashMovements(): HasMany
    {
        return $this->hasMany(CashMovement::class, 'cod_settlement_id');
    }
}

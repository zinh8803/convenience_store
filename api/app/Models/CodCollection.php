<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CodCollection extends Model
{
    protected $table = 'cod_collections';

    protected $fillable = [
        'delivery_id',
        'payment_id',
        'collector_branch_user_id',
        'amount',
        'collected_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'collected_at' => 'datetime',
        ];
    }

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class, 'delivery_id');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class, 'payment_id');
    }

    public function collectorBranchUser(): BelongsTo
    {
        return $this->belongsTo(BranchUser::class, 'collector_branch_user_id');
    }

    public function settlementItem(): HasOne
    {
        return $this->hasOne(CodSettlementItem::class, 'cod_collection_id');
    }
}

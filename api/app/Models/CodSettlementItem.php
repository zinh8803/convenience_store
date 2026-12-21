<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CodSettlementItem extends Model
{
    protected $table = 'cod_settlement_items';

    protected $fillable = [
        'cod_settlement_id',
        'cod_collection_id',
        'expected_amount',
        'allocated_received_amount',
    ];

    protected function casts(): array
    {
        return [
            'expected_amount' => 'integer',
            'allocated_received_amount' => 'integer',
        ];
    }

    public function codSettlement(): BelongsTo
    {
        return $this->belongsTo(CodSettlement::class, 'cod_settlement_id');
    }

    public function codCollection(): BelongsTo
    {
        return $this->belongsTo(CodCollection::class, 'cod_collection_id');
    }
}

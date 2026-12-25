<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryLotBalance extends Model
{
    protected $table = 'inventory_lot_balances';

    protected $fillable = [
        'inventory_balance_id',
        'lot_id',
        'on_hand_qty',
        'reserved_qty',
    ];

    protected function casts(): array
    {
        return [
            'on_hand_qty' => 'decimal:3',
            'reserved_qty' => 'decimal:3',
        ];
    }

    public function inventoryBalance(): BelongsTo
    {
        return $this->belongsTo(InventoryBalance::class, 'inventory_balance_id');
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(InventoryLot::class, 'lot_id');
    }
}

<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryBalance extends Model
{
    protected $table = 'inventory_balances';

    protected $fillable = [
        'stock_location_id',
        'variant_id',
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

    public function stockLocation(): BelongsTo
    {
        return $this->belongsTo(StockLocation::class, 'stock_location_id');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function lotBalances(): HasMany
    {
        return $this->hasMany(InventoryLotBalance::class, 'inventory_balance_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class, 'inventory_balance_id');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(StockReservation::class, 'inventory_balance_id');
    }
}

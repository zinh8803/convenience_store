<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryLot extends Model
{
    protected $table = 'inventory_lots';

    protected $fillable = [
        'variant_id',
        'lot_code',
        'manufactured_at',
        'expires_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'manufactured_at' => 'date',
            'expires_at' => 'date',
        ];
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function lotBalances(): HasMany
    {
        return $this->hasMany(InventoryLotBalance::class, 'lot_id');
    }

    public function documentItems(): HasMany
    {
        return $this->hasMany(InventoryDocumentItem::class, 'lot_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class, 'lot_id');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(StockReservation::class, 'lot_id');
    }
}

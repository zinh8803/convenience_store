<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockTransferItem extends Model
{
    protected $table = 'stock_transfer_items';

    protected $fillable = [
        'stock_transfer_id',
        'variant_id',
        'lot_id',
        'requested_qty',
        'dispatched_qty',
        'received_qty', 'returned_qty', 'lost_qty',
    ];

    protected function casts(): array
    {
        return [
            'requested_qty' => 'decimal:3',
            'dispatched_qty' => 'decimal:3',
            'received_qty' => 'decimal:3', 'returned_qty' => 'decimal:3', 'lost_qty' => 'decimal:3',
        ];
    }

    public function stockTransfer(): BelongsTo
    {
        return $this->belongsTo(StockTransfer::class, 'stock_transfer_id');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(InventoryLot::class, 'lot_id');
    }

    public function inventoryDocumentItems(): HasMany
    {
        return $this->hasMany(InventoryDocumentItem::class, 'stock_transfer_item_id');
    }
}

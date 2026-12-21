<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockCountItem extends Model
{
    protected $table = 'stock_count_items';

    protected $fillable = [
        'stock_count_id',
        'variant_id',
        'lot_id',
        'system_qty_snapshot',
        'counted_qty',
        'counted_at',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'system_qty_snapshot' => 'decimal:3',
            'counted_qty' => 'decimal:3',
            'counted_at' => 'datetime',
        ];
    }

    public function stockCount(): BelongsTo
    {
        return $this->belongsTo(StockCount::class, 'stock_count_id');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(InventoryLot::class, 'lot_id');
    }
}

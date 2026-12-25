<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryMovement extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'inventory_movements';

    protected $fillable = [
        'inventory_balance_id',
        'lot_id',
        'document_item_id',
        'order_item_id',
        'quantity_delta',
        'movement_type',
        'operation_key',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity_delta' => 'decimal:3',
            'occurred_at' => 'datetime',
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

    public function documentItem(): BelongsTo
    {
        return $this->belongsTo(InventoryDocumentItem::class, 'document_item_id');
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }
}

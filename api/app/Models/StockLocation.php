<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockLocation extends Model
{
    protected $table = 'stock_locations';

    protected $fillable = [
        'branch_id',
        'code',
        'name',
        'type',
        'is_sellable',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'is_sellable' => 'boolean',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function inventoryBalances(): HasMany
    {
        return $this->hasMany(InventoryBalance::class, 'stock_location_id');
    }

    public function documentItems(): HasMany
    {
        return $this->hasMany(InventoryDocumentItem::class, 'stock_location_id');
    }

    public function outgoingTransfers(): HasMany
    {
        return $this->hasMany(StockTransfer::class, 'from_location_id');
    }

    public function incomingTransfers(): HasMany
    {
        return $this->hasMany(StockTransfer::class, 'to_location_id');
    }

    public function stockCounts(): HasMany
    {
        return $this->hasMany(StockCount::class, 'stock_location_id');
    }
}

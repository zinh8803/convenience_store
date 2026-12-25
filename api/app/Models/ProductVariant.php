<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductVariant extends Model
{
    protected $table = 'product_variants';

    protected $fillable = [
        'product_id',
        'sku',
        'name',
        'unit_id',
        'default_price',
        'track_lot',
        'track_expiry',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'default_price' => 'integer',
            'track_lot' => 'boolean',
            'track_expiry' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function barcodes(): HasMany
    {
        return $this->hasMany(ProductBarcode::class, 'variant_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ResourceLink::class, 'variant_id')->orderBy('sort_order')->orderBy('id');
    }

    public function branchProducts(): HasMany
    {
        return $this->hasMany(BranchProduct::class, 'variant_id');
    }

    public function branchPrices(): HasMany
    {
        return $this->hasMany(BranchPrice::class, 'variant_id');
    }

    public function supplierProducts(): HasMany
    {
        return $this->hasMany(SupplierProduct::class, 'variant_id');
    }

    public function inventoryLots(): HasMany
    {
        return $this->hasMany(InventoryLot::class, 'variant_id');
    }

    public function inventoryBalances(): HasMany
    {
        return $this->hasMany(InventoryBalance::class, 'variant_id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'variant_id');
    }

    public function promotions(): BelongsToMany
    {
        return $this->belongsToMany(Promotion::class, 'promotion_variants', 'variant_id', 'promotion_id')
            ->using(PromotionVariant::class)
            ->withTimestamps();
    }
}

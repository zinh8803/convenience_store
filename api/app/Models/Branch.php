<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Branch extends Model
{
    protected $table = 'branches';

    protected $fillable = [
        'code',
        'name',
        'phone',
        'address',
        'latitude',
        'longitude',
        'timezone',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    public function businessHours(): HasMany
    {
        return $this->hasMany(BranchBusinessHour::class, 'branch_id');
    }

    public function dateOverrides(): HasMany
    {
        return $this->hasMany(BranchDateOverride::class, 'branch_id');
    }

    public function stockLocations(): HasMany
    {
        return $this->hasMany(StockLocation::class, 'branch_id');
    }

    public function branchUsers(): HasMany
    {
        return $this->hasMany(BranchUser::class, 'branch_id');
    }

    public function branchProducts(): HasMany
    {
        return $this->hasMany(BranchProduct::class, 'branch_id');
    }

    public function branchPrices(): HasMany
    {
        return $this->hasMany(BranchPrice::class, 'branch_id');
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class, 'branch_id');
    }

    public function inventoryDocuments(): HasMany
    {
        return $this->hasMany(InventoryDocument::class, 'branch_id');
    }

    public function carts(): HasMany
    {
        return $this->hasMany(Cart::class, 'branch_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'branch_id');
    }

    public function receivedReturns(): HasMany
    {
        return $this->hasMany(OrderReturn::class, 'receiving_branch_id');
    }

    public function promotions(): BelongsToMany
    {
        return $this->belongsToMany(Promotion::class, 'promotion_branches', 'branch_id', 'promotion_id')
            ->using(PromotionBranch::class)
            ->withTimestamps();
    }

    public function customerNotes(): HasMany
    {
        return $this->hasMany(CustomerNote::class, 'branch_id');
    }

    public function codSettlements(): HasMany
    {
        return $this->hasMany(CodSettlement::class, 'branch_id');
    }

    public function posTerminals(): HasMany
    {
        return $this->hasMany(PosTerminal::class, 'branch_id');
    }

    public function settings(): HasMany
    {
        return $this->hasMany(BranchSetting::class, 'branch_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'branch_id');
    }
}

<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Promotion extends Model
{
    protected $table = 'promotions';

    protected $fillable = [
        'name',
        'type',
        'discount_type',
        'discount_value',
        'max_discount',
        'min_order_amount',
        'starts_at',
        'ends_at',
        'timezone',
        'priority',
        'stacking_group',
        'is_stackable',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'discount_value' => 'decimal:6',
            'max_discount' => 'integer',
            'min_order_amount' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'priority' => 'integer',
            'is_stackable' => 'boolean',
        ];
    }

    public function timeWindows(): HasMany
    {
        return $this->hasMany(PromotionTimeWindow::class, 'promotion_id');
    }

    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class, 'promotion_branches', 'promotion_id', 'branch_id')
            ->using(PromotionBranch::class)
            ->withTimestamps();
    }

    public function variants(): BelongsToMany
    {
        return $this->belongsToMany(ProductVariant::class, 'promotion_variants', 'promotion_id', 'variant_id')
            ->using(PromotionVariant::class)
            ->withTimestamps();
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'promotion_categories', 'promotion_id', 'category_id')
            ->using(PromotionCategory::class)
            ->withTimestamps();
    }

    public function membershipTiers(): BelongsToMany
    {
        return $this->belongsToMany(MembershipTier::class, 'promotion_membership_tiers', 'promotion_id', 'membership_tier_id')
            ->using(PromotionMembershipTier::class)
            ->withTimestamps();
    }

    public function coupons(): HasMany
    {
        return $this->hasMany(Coupon::class, 'promotion_id');
    }

    public function orderAdjustments(): HasMany
    {
        return $this->hasMany(OrderAdjustment::class, 'promotion_id');
    }
}

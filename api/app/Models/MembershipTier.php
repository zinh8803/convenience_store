<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MembershipTier extends Model
{
    protected $table = 'membership_tiers';

    protected $fillable = [
        'code',
        'name',
        'rank',
        'minimum_qualified_spend',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'rank' => 'integer',
            'minimum_qualified_spend' => 'integer',
        ];
    }

    public function customerMemberships(): HasMany
    {
        return $this->hasMany(CustomerMembership::class, 'membership_tier_id');
    }

    public function promotions(): BelongsToMany
    {
        return $this->belongsToMany(Promotion::class, 'promotion_membership_tiers', 'membership_tier_id', 'promotion_id')
            ->using(PromotionMembershipTier::class)
            ->withTimestamps();
    }
}

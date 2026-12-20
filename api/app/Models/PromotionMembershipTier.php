<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

class PromotionMembershipTier extends Pivot
{
    protected $table = 'promotion_membership_tiers';

    public $incrementing = false;

    public $timestamps = true;

    protected $fillable = [
        'promotion_id',
        'membership_tier_id',
    ];

    public function promotion(): BelongsTo
    {
        return $this->belongsTo(Promotion::class, 'promotion_id');
    }

    public function membershipTier(): BelongsTo
    {
        return $this->belongsTo(MembershipTier::class, 'membership_tier_id');
    }
}

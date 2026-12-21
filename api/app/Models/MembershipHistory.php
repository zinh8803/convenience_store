<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MembershipHistory extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'membership_history';

    protected $fillable = [
        'customer_id',
        'from_tier_id',
        'to_tier_id',
        'reason',
        'effective_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'effective_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function fromTier(): BelongsTo
    {
        return $this->belongsTo(MembershipTier::class, 'from_tier_id');
    }

    public function toTier(): BelongsTo
    {
        return $this->belongsTo(MembershipTier::class, 'to_tier_id');
    }
}

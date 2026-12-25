<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerMembership extends Model
{
    protected $table = 'customer_memberships';

    protected $fillable = [
        'customer_id',
        'membership_tier_id',
        'qualified_spend',
        'period_start',
        'period_end',
        'tier_expires_at',
    ];

    protected function casts(): array
    {
        return [
            'qualified_spend' => 'integer',
            'period_start' => 'date',
            'period_end' => 'date',
            'tier_expires_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function membershipTier(): BelongsTo
    {
        return $this->belongsTo(MembershipTier::class, 'membership_tier_id');
    }
}

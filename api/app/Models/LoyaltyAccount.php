<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LoyaltyAccount extends Model
{
    protected $table = 'loyalty_accounts';

    protected $fillable = [
        'customer_id',
        'points_balance',
        'reserved_points',
    ];

    protected function casts(): array
    {
        return [
            'points_balance' => 'integer',
            'reserved_points' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(LoyaltyEntry::class, 'loyalty_account_id');
    }
}

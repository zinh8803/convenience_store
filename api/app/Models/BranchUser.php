<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BranchUser extends Model
{
    protected $table = 'branch_users';

    protected $fillable = [
        'branch_id',
        'user_id',
        'employee_code',
        'status',
        'joined_at',
        'left_at',
    ];

    protected function casts(): array
    {
        return [
            'joined_at' => 'datetime',
            'left_at' => 'datetime',
        ];
    }

    public function scopeOnDuty(Builder $query): void
    {
        $query->where('status', 'active')->where('joined_at', '<=', now())->whereNull('left_at');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'branch_user_roles', 'branch_user_id', 'role_id')
            ->using(BranchUserRole::class)
            ->withTimestamps();
    }

    public function cashierShifts(): HasMany
    {
        return $this->hasMany(CashierShift::class, 'cashier_branch_user_id');
    }

    public function deliveryAssignments(): HasMany
    {
        return $this->hasMany(DeliveryAssignment::class, 'branch_user_id');
    }

    public function codCollections(): HasMany
    {
        return $this->hasMany(CodCollection::class, 'collector_branch_user_id');
    }

    public function codSettlements(): HasMany
    {
        return $this->hasMany(CodSettlement::class, 'shipper_branch_user_id');
    }
}

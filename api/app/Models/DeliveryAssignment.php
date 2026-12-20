<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryAssignment extends Model
{
    protected $table = 'delivery_assignments';

    protected $fillable = [
        'delivery_id',
        'branch_user_id',
        'assigned_by',
        'assigned_at',
        'accepted_at',
        'ended_at',
        'end_reason',
    ];

    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
            'accepted_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class, 'delivery_id');
    }

    public function branchUser(): BelongsTo
    {
        return $this->belongsTo(BranchUser::class, 'branch_user_id');
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function events(): HasMany
    {
        return $this->hasMany(DeliveryEvent::class, 'assignment_id');
    }
}

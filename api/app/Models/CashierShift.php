<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashierShift extends Model
{
    protected $table = 'cashier_shifts';

    protected $hidden = ['pair_hash', 'display_hash', 'basket'];

    protected $fillable = [
        'pos_terminal_id',
        'cashier_branch_user_id',
        'status',
        'opening_cash',
        'expected_closing_cash',
        'actual_closing_cash',
        'difference_amount',
        'opened_at',
        'closed_at',
        'closed_by',
    ];

    protected function casts(): array
    {
        return [
            'opening_cash' => 'integer',
            'basket' => 'array', 'version' => 'integer',
            'expected_closing_cash' => 'integer',
            'actual_closing_cash' => 'integer',
            'difference_amount' => 'integer',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function posTerminal(): BelongsTo
    {
        return $this->belongsTo(PosTerminal::class, 'pos_terminal_id');
    }

    public function cashierBranchUser(): BelongsTo
    {
        return $this->belongsTo(BranchUser::class, 'cashier_branch_user_id');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'cashier_shift_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'cashier_shift_id');
    }

    public function cashMovements(): HasMany
    {
        return $this->hasMany(CashMovement::class, 'cashier_shift_id');
    }
}

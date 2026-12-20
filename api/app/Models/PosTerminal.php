<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PosTerminal extends Model
{
    protected $table = 'pos_terminals';

    protected $fillable = [
        'branch_id',
        'code',
        'name',
        'device_identifier',
        'status',
        'registered_at',
        'last_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'registered_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function authSessions(): HasMany
    {
        return $this->hasMany(AuthSession::class, 'pos_terminal_id');
    }

    public function cashierShifts(): HasMany
    {
        return $this->hasMany(CashierShift::class, 'pos_terminal_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'pos_terminal_id');
    }

    public function receiptPrintLogs(): HasMany
    {
        return $this->hasMany(ReceiptPrintLog::class, 'pos_terminal_id');
    }
}

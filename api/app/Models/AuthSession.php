<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AuthSession extends Model
{
    protected $table = 'auth_sessions';

    protected $fillable = [
        'public_id',
        'user_id',
        'client_type',
        'device_name',
        'device_identifier',
        'pos_terminal_id',
        'ip_address',
        'user_agent',
        'last_seen_at',
        'expires_at',
        'revoked_at',
        'revoked_reason',
    ];

    protected function casts(): array
    {
        return [
            'last_seen_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function posTerminal(): BelongsTo
    {
        return $this->belongsTo(PosTerminal::class, 'pos_terminal_id');
    }

    public function refreshTokens(): HasMany
    {
        return $this->hasMany(RefreshToken::class, 'auth_session_id');
    }

    public function pushDevices(): HasMany
    {
        return $this->hasMany(PushDevice::class, 'auth_session_id');
    }
}

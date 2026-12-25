<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PushDevice extends Model
{
    protected $table = 'push_devices';

    protected $fillable = [
        'auth_session_id',
        'platform',
        'provider',
        'push_token',
        'last_seen_at',
        'disabled_at',
    ];

    protected $hidden = [
        'push_token',
    ];

    protected function casts(): array
    {
        return [
            'last_seen_at' => 'datetime',
            'disabled_at' => 'datetime',
        ];
    }

    public function authSession(): BelongsTo
    {
        return $this->belongsTo(AuthSession::class, 'auth_session_id');
    }
}

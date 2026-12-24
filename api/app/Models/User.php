<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory;

    protected $table = 'users';

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password_hash',
        'status',
        'email_verified_at',
        'phone_verified_at',
        'last_login_at',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password_hash' => 'hashed',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $user) {
            foreach (['phone', 'email'] as $field) {
                if ($user->isDirty($field)) {
                    $user->{$field.'_verified_at'} = null;
                }
            }
        });

        static::updated(function (self $user) {
            if ($user->wasChanged(['email', 'phone', 'password_hash', 'status'])) {
                AccountChallenge::where('user_id', $user->id)
                    ->whereIn('purpose', ['verify_email', 'verify_phone', 'reset_password', 'staff_login'])
                    ->whereNull('consumed_at')->update(['consumed_at' => now()]);
            }
        });
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function customer(): HasOne
    {
        return $this->hasOne(Customer::class, 'user_id');
    }

    public function globalRoles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_global_roles', 'user_id', 'role_id')
            ->using(UserGlobalRole::class)
            ->withTimestamps();
    }

    public function branchUsers(): HasMany
    {
        return $this->hasMany(BranchUser::class, 'user_id');
    }

    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class, 'branch_users', 'user_id', 'branch_id')
            ->withPivot(['id', 'employee_code', 'status', 'joined_at', 'left_at'])
            ->withTimestamps();
    }

    public function authSessions(): HasMany
    {
        return $this->hasMany(AuthSession::class, 'user_id');
    }

    public function accountChallenges(): HasMany
    {
        return $this->hasMany(AccountChallenge::class, 'user_id');
    }

    public function createdOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'created_by');
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'author_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class, 'user_id');
    }

    public function customerNotes(): HasMany
    {
        return $this->hasMany(CustomerNote::class, 'author_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'actor_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'user_id');
    }
}

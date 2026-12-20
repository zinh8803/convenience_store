<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    protected $table = 'roles';

    protected $fillable = [
        'code',
        'name',
        'scope_type',
    ];

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permissions', 'role_id', 'permission_id')
            ->using(RolePermission::class)
            ->withTimestamps();
    }

    public function globalUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_global_roles', 'role_id', 'user_id')
            ->using(UserGlobalRole::class)
            ->withTimestamps();
    }

    public function branchUsers(): BelongsToMany
    {
        return $this->belongsToMany(BranchUser::class, 'branch_user_roles', 'role_id', 'branch_user_id')
            ->using(BranchUserRole::class)
            ->withTimestamps();
    }
}

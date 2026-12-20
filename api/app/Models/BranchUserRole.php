<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

class BranchUserRole extends Pivot
{
    protected $table = 'branch_user_roles';

    public $incrementing = false;

    public $timestamps = true;

    protected $fillable = [
        'branch_user_id',
        'role_id',
    ];

    public function branchUser(): BelongsTo
    {
        return $this->belongsTo(BranchUser::class, 'branch_user_id');
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }
}

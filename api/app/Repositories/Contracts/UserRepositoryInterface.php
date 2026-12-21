<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\AuthSession;
use App\Models\BranchUser;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface UserRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateUsers(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function findByIdentifier(string $identifier): ?User;

    public function listRoles(?string $scopeType = null): Collection;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createRole(array $attributes): Role;

    public function findRoleOrFail(int|string $roleId): Role;

    public function listPermissions(): Collection;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createPermission(array $attributes): Permission;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateBranchUsers(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function upsertBranchUser(int $branchId, int $userId, array $attributes): BranchUser;

    public function findBranchUserOrFail(int|string $id): BranchUser;

    public function listActiveSessionsForUser(int $userId): Collection;

    public function findSessionForUserOrFail(int $userId, int|string $sessionId): AuthSession;
}

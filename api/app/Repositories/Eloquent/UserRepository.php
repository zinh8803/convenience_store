<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\AuthSession;
use App\Models\BranchUser;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class UserRepository extends BaseRepository implements UserRepositoryInterface
{
    public function __construct(User $model)
    {
        parent::__construct($model);
    }

    public function paginateUsers(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = $this->query()->with(['globalRoles', 'branchUsers.branch', 'branchUsers.roles', 'customer']);

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['q'])) {
            $q = (string) $filters['q'];
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%");
            });
        }

        return $query->latest('id')->paginate($perPage);
    }

    public function findByIdentifier(string $identifier): ?User
    {
        return User::query()
            ->where('email', $identifier)
            ->orWhere('phone', $identifier)
            ->first();
    }

    public function listRoles(?string $scopeType = null): Collection
    {
        return Role::query()
            ->with('permissions')
            ->when($scopeType !== null, fn ($q) => $q->where('scope_type', $scopeType))
            ->orderBy('code')
            ->get();
    }

    public function createRole(array $attributes): Role
    {
        return Role::query()->create($attributes);
    }

    public function findRoleOrFail(int|string $roleId): Role
    {
        return Role::query()->with('permissions')->findOrFail($roleId);
    }

    public function listPermissions(): Collection
    {
        return Permission::query()->orderBy('code')->get();
    }

    public function createPermission(array $attributes): Permission
    {
        return Permission::query()->create($attributes);
    }

    public function paginateBranchUsers(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return BranchUser::query()
            ->with(['user', 'branch', 'roles'])
            ->when(! empty($filters['branch_id']), fn ($q) => $q->where('branch_id', (int) $filters['branch_id']))
            ->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->latest('id')
            ->paginate($perPage);
    }

    public function upsertBranchUser(int $branchId, int $userId, array $attributes): BranchUser
    {
        return BranchUser::query()->updateOrCreate(
            ['branch_id' => $branchId, 'user_id' => $userId],
            $attributes
        );
    }

    public function findBranchUserOrFail(int|string $id): BranchUser
    {
        return BranchUser::query()->with(['user', 'branch', 'roles'])->findOrFail($id);
    }

    public function listActiveSessionsForUser(int $userId): Collection
    {
        return AuthSession::query()
            ->where('user_id', $userId)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->orderByDesc('last_seen_at')
            ->get();
    }

    public function findSessionForUserOrFail(int $userId, int|string $sessionId): AuthSession
    {
        return AuthSession::query()
            ->where('user_id', $userId)
            ->findOrFail($sessionId);
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\AuthSession;
use App\Models\BranchUser;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Repositories\Contracts\BranchRepositoryInterface;
use App\Repositories\Contracts\InfrastructureRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StaffAndRoleService
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly BranchRepositoryInterface $branches,
        private readonly InfrastructureRepositoryInterface $infrastructure,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateUsers(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->users->paginateUsers($filters, $perPage);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createUser(array $data, ?int $actorId = null): User
    {
        return DB::transaction(function () use ($data, $actorId): User {
            /** @var User $user */
            $user = $this->users->create([
                'name' => $data['name'],
                'email' => isset($data['email']) ? strtolower(trim((string) $data['email'])) : null,
                'phone' => $data['phone'] ?? null,
                'password_hash' => $data['password'] ?? null,
                'status' => $data['status'] ?? 'active',
            ]);

            if (! empty($data['global_role_ids'])) {
                $this->syncGlobalRoles($user, $data['global_role_ids']);
            }

            $this->infrastructure->recordAudit([
                'actor_id' => $actorId,
                'branch_id' => null,
                'action' => 'user.created',
                'entity_type' => 'user',
                'entity_id' => (string) $user->id,
                'before_json' => null,
                'after_json' => ['id' => $user->id, 'status' => $user->status],
                'occurred_at' => now(),
            ]);

            return $user->load(['globalRoles', 'branchUsers.branch', 'branchUsers.roles']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateUser(int|string $userId, array $data, ?int $actorId = null): User
    {
        return DB::transaction(function () use ($userId, $data, $actorId): User {
            /** @var User $user */
            $user = $this->users->findOrFail($userId, [], true);

            $payload = array_filter([
                'name' => $data['name'] ?? null,
                'email' => array_key_exists('email', $data) ? ($data['email'] ? strtolower(trim((string) $data['email'])) : null) : null,
                'phone' => $data['phone'] ?? null,
                'status' => $data['status'] ?? null,
            ], fn ($v) => $v !== null);

            if (! empty($data['password'])) {
                $payload['password_hash'] = $data['password'];
            }

            /** @var User $updated */
            $updated = $this->users->update($user, $payload);

            if (array_key_exists('global_role_ids', $data) && is_array($data['global_role_ids'])) {
                $this->syncGlobalRoles($updated, $data['global_role_ids']);
            }

            $this->infrastructure->recordAudit([
                'actor_id' => $actorId,
                'branch_id' => null,
                'action' => 'user.updated',
                'entity_type' => 'user',
                'entity_id' => (string) $updated->id,
                'before_json' => null,
                'after_json' => ['status' => $updated->status],
                'occurred_at' => now(),
            ]);

            return $updated->load(['globalRoles', 'branchUsers.branch', 'branchUsers.roles']);
        });
    }

    public function listRoles(?string $scopeType = null): Collection
    {
        return $this->users->listRoles($scopeType);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createRole(array $data): Role
    {
        return DB::transaction(function () use ($data): Role {
            $role = $this->users->createRole([
                'code' => strtolower(trim((string) $data['code'])),
                'name' => $data['name'],
                'scope_type' => $data['scope_type'],
            ]);

            if (! empty($data['permission_ids']) && is_array($data['permission_ids'])) {
                $role->permissions()->sync($data['permission_ids']);
            }

            return $role->load('permissions');
        });
    }

    /**
     * @param  array<int, int|string>  $permissionIds
     */
    public function syncRolePermissions(int|string $roleId, array $permissionIds): Role
    {
        $role = $this->users->findRoleOrFail($roleId);
        $role->permissions()->sync($permissionIds);

        return $role->load('permissions');
    }

    public function listPermissions(): Collection
    {
        return $this->users->listPermissions();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createPermission(array $data): Permission
    {
        return $this->users->createPermission([
            'code' => strtolower(trim((string) $data['code'])),
            'name' => $data['name'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateBranchUsers(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->users->paginateBranchUsers($filters, $perPage);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function assignBranchStaff(array $data, ?int $actorId = null): BranchUser
    {
        return DB::transaction(function () use ($data, $actorId): BranchUser {
            $branch = $this->branches->findOrFail($data['branch_id']);
            $user = $this->users->findOrFail($data['user_id']);

            $current = BranchUser::where('user_id', $user->id)->where('branch_id', $branch->id)->lockForUpdate()->first();
            $status = $data['status'] ?? $current?->status ?? 'active';
            $branchUser = $this->users->upsertBranchUser((int) $branch->id, (int) $user->id, [
                'employee_code' => array_key_exists('employee_code', $data) ? $data['employee_code'] : $current?->employee_code,
                'status' => $status,
                'joined_at' => $data['joined_at'] ?? $current?->joined_at ?? now(),
                'left_at' => $status === 'inactive' ? ($data['left_at'] ?? $current?->left_at ?? now()) : null,
            ]);

            if (array_key_exists('role_ids', $data) && is_array($data['role_ids'])) {
                $invalidCount = Role::query()
                    ->whereIn('id', $data['role_ids'])
                    ->where('scope_type', '!=', 'branch')
                    ->count();

                if ($invalidCount > 0) {
                    throw ValidationException::withMessages([
                        'role_ids' => ['Chỉ được gán vai trò có scope_type = branch cho nhân sự chi nhánh.'],
                    ]);
                }

                $branchUser->roles()->sync($data['role_ids']);
            }

            $this->infrastructure->recordAudit([
                'actor_id' => $actorId,
                'branch_id' => (int) $branch->id,
                'action' => 'branch_user.assigned',
                'entity_type' => 'branch_user',
                'entity_id' => (string) $branchUser->id,
                'before_json' => null,
                'after_json' => ['user_id' => $user->id, 'status' => $branchUser->status],
                'occurred_at' => now(),
            ]);

            return $branchUser->load(['user', 'branch', 'roles']);
        });
    }

    public function listUserSessions(int|string $userId): Collection
    {
        $user = $this->users->findOrFail($userId);

        return $this->users->listActiveSessionsForUser((int) $user->id);
    }

    public function revokeUserSession(int|string $userId, int|string $sessionId, ?string $reason, ?int $actorId = null): AuthSession
    {
        return DB::transaction(function () use ($userId, $sessionId, $reason, $actorId): AuthSession {
            $user = $this->users->findOrFail($userId);
            $session = $this->users->findSessionForUserOrFail((int) $user->id, $sessionId);

            if ($session->revoked_at === null) {
                $session->fill([
                    'revoked_at' => now(),
                    'revoked_reason' => $reason ?? 'revoked_by_admin',
                ])->save();

                $session->refreshTokens()->whereNull('revoked_at')->update(['revoked_at' => now()]);
            }

            $this->infrastructure->recordAudit([
                'actor_id' => $actorId,
                'branch_id' => null,
                'action' => 'auth_session.revoked_by_admin',
                'entity_type' => 'auth_session',
                'entity_id' => (string) $session->id,
                'before_json' => null,
                'after_json' => ['user_id' => $user->id, 'revoked_reason' => $session->revoked_reason],
                'occurred_at' => now(),
            ]);

            return $session->refresh();
        });
    }

    /**
     * @param  array<int, int|string>  $roleIds
     */
    private function syncGlobalRoles(User $user, array $roleIds): void
    {
        $invalidCount = Role::query()
            ->whereIn('id', $roleIds)
            ->where('scope_type', '!=', 'global')
            ->count();

        if ($invalidCount > 0) {
            throw ValidationException::withMessages([
                'global_role_ids' => ['Chỉ được gán vai trò có scope_type = global vào user_global_roles.'],
            ]);
        }

        $user->globalRoles()->sync($roleIds);
    }
}

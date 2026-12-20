<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ApiController;
use App\Http\Requests\Admin\AssignBranchStaffRequest;
use App\Http\Requests\Admin\StorePermissionRequest;
use App\Http\Requests\Admin\StoreRoleRequest;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\SyncRolePermissionsRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Http\Resources\Admin\BranchUserResource;
use App\Http\Resources\Admin\RoleResource;
use App\Http\Resources\Admin\UserResource;
use App\Http\Resources\Customer\AuthSessionResource;
use App\Services\Admin\StaffAndRoleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserAndRoleController extends ApiController
{
    public function __construct(
        private readonly StaffAndRoleService $staffService,
    ) {}

    public function users(Request $request): JsonResponse
    {
        $paginator = $this->staffService->paginateUsers(
            $request->only(['status', 'q']),
            (int) $request->integer('per_page', 20)
        );

        return $this->paginated($paginator, UserResource::class);
    }

    public function storeUser(StoreUserRequest $request): JsonResponse
    {
        $user = $this->staffService->createUser($request->validated(), $this->optionalUserId($request));

        return $this->created(new UserResource($user));
    }

    public function updateUser(UpdateUserRequest $request, string $id): JsonResponse
    {
        $user = $this->staffService->updateUser($id, $request->validated(), $this->optionalUserId($request));

        return $this->ok(new UserResource($user));
    }

    public function roles(Request $request): JsonResponse
    {
        $scope = $request->filled('scope_type') ? (string) $request->input('scope_type') : null;

        return $this->ok(RoleResource::collection($this->staffService->listRoles($scope)));
    }

    public function storeRole(StoreRoleRequest $request): JsonResponse
    {
        $role = $this->staffService->createRole($request->validated());

        return $this->created(new RoleResource($role));
    }

    public function syncRolePermissions(SyncRolePermissionsRequest $request, string $id): JsonResponse
    {
        $role = $this->staffService->syncRolePermissions($id, $request->validated('permission_ids'));

        return $this->ok(new RoleResource($role));
    }

    public function permissions(): JsonResponse
    {
        return $this->ok($this->staffService->listPermissions());
    }

    public function storePermission(StorePermissionRequest $request): JsonResponse
    {
        return $this->created($this->staffService->createPermission($request->validated()));
    }

    public function branchStaff(Request $request): JsonResponse
    {
        $paginator = $this->staffService->paginateBranchUsers(
            $request->only(['branch_id', 'status']),
            (int) $request->integer('per_page', 20)
        );

        return $this->paginated($paginator, BranchUserResource::class);
    }

    public function assignBranchStaff(AssignBranchStaffRequest $request): JsonResponse
    {
        $assignment = $this->staffService->assignBranchStaff($request->validated(), $this->optionalUserId($request));

        return $this->created(new BranchUserResource($assignment));
    }

    public function userSessions(string $userId): JsonResponse
    {
        $sessions = $this->staffService->listUserSessions($userId);

        return $this->ok(AuthSessionResource::collection($sessions));
    }

    public function revokeUserSession(Request $request, string $userId, string $sessionId): JsonResponse
    {
        $reason = $request->filled('reason') ? (string) $request->input('reason') : null;
        $session = $this->staffService->revokeUserSession($userId, $sessionId, $reason, $this->optionalUserId($request));

        return $this->ok(new AuthSessionResource($session));
    }
}

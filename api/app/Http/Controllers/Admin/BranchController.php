<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ApiController;
use App\Http\Requests\Admin\SaveBranchDateOverrideRequest;
use App\Http\Requests\Admin\StoreBranchRequest;
use App\Http\Requests\Admin\StoreStockLocationRequest;
use App\Http\Requests\Admin\UpdateBranchHoursRequest;
use App\Http\Requests\Admin\UpdateBranchRequest;
use App\Http\Requests\Admin\UpsertSettingRequest;
use App\Http\Resources\Admin\BranchResource;
use App\Services\Admin\BranchManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BranchController extends ApiController
{
    public function __construct(
        private readonly BranchManagementService $branchService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->branchService->paginateBranches(
            $request->only(['status', 'q']),
            (int) $request->integer('per_page', 20)
        );

        return $this->paginated($paginator, BranchResource::class);
    }

    public function show(string $id): JsonResponse
    {
        return $this->ok(new BranchResource($this->branchService->getBranch($id)));
    }

    public function store(StoreBranchRequest $request): JsonResponse
    {
        $branch = $this->branchService->createBranch($request->validated(), $this->optionalUserId($request));

        return $this->created(new BranchResource($branch));
    }

    public function update(UpdateBranchRequest $request, string $id): JsonResponse
    {
        $branch = $this->branchService->updateBranch($id, $request->validated(), $this->optionalUserId($request));

        return $this->ok(new BranchResource($branch));
    }

    public function updateBusinessHours(UpdateBranchHoursRequest $request, string $id): JsonResponse
    {
        $hours = $this->branchService->updateBusinessHours(
            $id,
            $request->validated('hours'),
            $this->optionalUserId($request)
        );

        return $this->ok($hours);
    }

    public function saveDateOverride(SaveBranchDateOverrideRequest $request, string $id): JsonResponse
    {
        $override = $this->branchService->saveDateOverride(
            $id,
            $request->validated(),
            $this->optionalUserId($request)
        );

        return $this->ok($override);
    }

    public function storeStockLocation(StoreStockLocationRequest $request, string $id): JsonResponse
    {
        $location = $this->branchService->createStockLocation($id, $request->validated());

        return $this->created($location);
    }

    public function upsertSetting(UpsertSettingRequest $request, string $id): JsonResponse
    {
        $setting = $this->branchService->upsertBranchSetting(
            $id,
            (string) $request->validated('key'),
            $request->validated('value'),
            $this->requireUserId($request)
        );

        return $this->ok($setting);
    }
}

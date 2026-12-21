<?php

declare(strict_types=1);

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\ApiController;
use App\Http\Resources\Customer\StorefrontBranchResource;
use App\Http\Resources\Customer\StorefrontCategoryResource;
use App\Http\Resources\Customer\StorefrontSkuResource;
use App\Services\Customer\StorefrontCatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogController extends ApiController
{
    public function __construct(
        private readonly StorefrontCatalogService $catalogService,
    ) {}

    public function branches(Request $request): JsonResponse
    {
        $lat = $request->filled('lat') ? (float) $request->input('lat') : null;
        $lng = $request->filled('lng') ? (float) $request->input('lng') : null;

        $branches = $this->catalogService->findBranches($lat, $lng);

        return $this->ok(StorefrontBranchResource::collection($branches));
    }

    public function categories(): JsonResponse
    {
        $categories = $this->catalogService->listActiveCategories();

        return $this->ok(StorefrontCategoryResource::collection($categories));
    }

    public function branchSkus(Request $request, string $branchId): JsonResponse
    {
        $paginator = $this->catalogService->paginateBranchSkus(
            $branchId,
            $request->only(['q', 'category_id']),
            (int) $request->integer('per_page', 20)
        );

        return $this->paginated($paginator, StorefrontSkuResource::class);
    }

    public function branchSkuDetail(string $branchId, string $skuId): JsonResponse
    {
        $variant = $this->catalogService->getBranchSkuDetail($branchId, $skuId);

        return $this->ok(new StorefrontSkuResource($variant));
    }
}

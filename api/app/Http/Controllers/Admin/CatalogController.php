<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ApiController;
use App\Http\Requests\Admin\ConfigureBranchProductRequest;
use App\Http\Requests\Admin\ScheduleBranchPriceRequest;
use App\Http\Requests\Admin\StoreBrandRequest;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\StoreUnitRequest;
use App\Http\Requests\Admin\StoreVariantRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Http\Resources\Admin\ProductResource;
use App\Http\Resources\Admin\ProductVariantResource;
use App\Models\BranchPrice;
use App\Services\Admin\CatalogManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogController extends ApiController
{
    public function __construct(
        private readonly CatalogManagementService $catalogService,
    ) {}

    public function brands(): JsonResponse
    {
        return $this->ok($this->catalogService->listBrands());
    }

    public function storeBrand(StoreBrandRequest $request): JsonResponse
    {
        return $this->created($this->catalogService->createBrand($request->validated()));
    }

    public function categories(): JsonResponse
    {
        return $this->ok($this->catalogService->listCategories());
    }

    public function storeCategory(StoreCategoryRequest $request): JsonResponse
    {
        return $this->created($this->catalogService->createCategory($request->validated()));
    }

    public function units(): JsonResponse
    {
        return $this->ok($this->catalogService->listUnits());
    }

    public function storeUnit(StoreUnitRequest $request): JsonResponse
    {
        return $this->created($this->catalogService->createUnit($request->validated()));
    }

    public function products(Request $request): JsonResponse
    {
        $paginator = $this->catalogService->paginateProducts(
            $request->only(['status', 'brand_id', 'category_id', 'q']),
            (int) $request->integer('per_page', 20)
        );

        return $this->paginated($paginator, ProductResource::class);
    }

    public function showProduct(string $id): JsonResponse
    {
        return $this->ok(new ProductResource($this->catalogService->getProduct($id)));
    }

    public function storeProduct(StoreProductRequest $request): JsonResponse
    {
        $product = $this->catalogService->createProduct($request->validated());

        return $this->created(new ProductResource($product));
    }

    public function updateProduct(UpdateProductRequest $request, string $id): JsonResponse
    {
        $product = $this->catalogService->updateProduct($id, $request->validated());

        return $this->ok(new ProductResource($product));
    }

    public function storeVariant(StoreVariantRequest $request, string $productId): JsonResponse
    {
        $variant = $this->catalogService->createVariant($productId, $request->validated());

        return $this->created(new ProductVariantResource($variant));
    }

    public function configureBranchProduct(
        ConfigureBranchProductRequest $request,
        string $branchId,
        string $variantId
    ): JsonResponse {
        $record = $this->catalogService->configureBranchProduct($branchId, $variantId, $request->validated());

        return $this->ok($record);
    }

    public function prices(string $branchId, string $variantId): JsonResponse
    {
        return $this->ok(BranchPrice::where('branch_id', $branchId)->where('variant_id', $variantId)
            ->latest('starts_at')->get(['id', 'price', 'starts_at', 'ends_at']));
    }

    public function scheduleBranchPrice(
        ScheduleBranchPriceRequest $request,
        string $branchId,
        string $variantId
    ): JsonResponse {
        $price = $this->catalogService->scheduleBranchPrice(
            $branchId,
            $variantId,
            $request->validated(),
            $this->requireUserId($request)
        );

        return $this->created($price);
    }
}

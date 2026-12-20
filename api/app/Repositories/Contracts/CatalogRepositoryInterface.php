<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\BranchPrice;
use App\Models\BranchProduct;
use App\Models\Brand;
use App\Models\Category;
use App\Models\ProductBarcode;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Unit;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface CatalogRepositoryInterface extends BaseRepositoryInterface
{
    public function listBrands(bool $onlyActive = false): Collection;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createBrand(array $attributes): Brand;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateBrand(int|string $id, array $attributes): Brand;

    public function listCategories(bool $onlyActive = false): Collection;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createCategory(array $attributes): Category;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateCategory(int|string $id, array $attributes): Category;

    public function listUnits(): Collection;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createUnit(array $attributes): Unit;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateProducts(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createVariant(array $attributes): ProductVariant;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateVariant(int|string $variantId, array $attributes): ProductVariant;

    public function findVariantOrFail(int|string $variantId): ProductVariant;

    public function findVariantByBarcode(string $barcode): ?ProductVariant;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function addBarcode(array $attributes): ProductBarcode;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function addImage(array $attributes): ProductImage;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function upsertBranchProduct(int $branchId, int $variantId, array $attributes): BranchProduct;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createBranchPrice(array $attributes): BranchPrice;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateBranchVariants(int $branchId, array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function resolveEffectivePrice(int $branchId, ProductVariant $variant, ?CarbonInterface $at = null): int;

    public function calculateSellableAvailableQty(int $branchId, int $variantId): string;
}

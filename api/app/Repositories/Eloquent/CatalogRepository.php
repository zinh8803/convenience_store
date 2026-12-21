<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\BranchPrice;
use App\Models\BranchProduct;
use App\Models\Brand;
use App\Models\Category;
use App\Models\InventoryBalance;
use App\Models\Product;
use App\Models\ProductBarcode;
use App\Models\ProductVariant;
use App\Models\ResourceLink;
use App\Models\Unit;
use App\Repositories\Contracts\CatalogRepositoryInterface;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class CatalogRepository extends BaseRepository implements CatalogRepositoryInterface
{
    public function __construct(Product $model)
    {
        parent::__construct($model);
    }

    public function listBrands(bool $onlyActive = false): Collection
    {
        return Brand::query()
            ->when($onlyActive, fn ($q) => $q->where('status', 'active'))
            ->orderBy('name')
            ->get();
    }

    public function createBrand(array $attributes): Brand
    {
        return Brand::query()->create($attributes);
    }

    public function updateBrand(int|string $id, array $attributes): Brand
    {
        $brand = Brand::query()->findOrFail($id);
        $brand->fill($attributes)->save();

        return $brand->refresh();
    }

    public function listCategories(bool $onlyActive = false): Collection
    {
        return Category::query()
            ->with('children')
            ->when($onlyActive, fn ($q) => $q->where('status', 'active'))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    public function createCategory(array $attributes): Category
    {
        return Category::query()->create($attributes);
    }

    public function updateCategory(int|string $id, array $attributes): Category
    {
        $category = Category::query()->findOrFail($id);
        $category->fill($attributes)->save();

        return $category->refresh();
    }

    public function listUnits(): Collection
    {
        return Unit::query()->orderBy('code')->get();
    }

    public function createUnit(array $attributes): Unit
    {
        return Unit::query()->create($attributes);
    }

    public function paginateProducts(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->query()
            ->with(['brand', 'categories', 'variants.unit', 'variants.barcodes', 'images'])
            ->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->when(! empty($filters['brand_id']), fn ($q) => $q->where('brand_id', (int) $filters['brand_id']))
            ->when(! empty($filters['category_id']), function ($q) use ($filters) {
                $catId = (int) $filters['category_id'];
                $q->whereHas('categories', fn ($sub) => $sub->where('categories.id', $catId));
            })
            ->when(! empty($filters['q']), function ($q) use ($filters) {
                $term = (string) $filters['q'];
                $q->where(function ($sub) use ($term) {
                    $sub->where('name', 'like', "%{$term}%")
                        ->orWhere('slug', 'like', "%{$term}%")
                        ->orWhereHas('variants', fn ($vq) => $vq->where('sku', 'like', "%{$term}%")
                            ->orWhere('name', 'like', "%{$term}%"));
                });
            })
            ->latest('id')
            ->paginate($perPage);
    }

    public function createVariant(array $attributes): ProductVariant
    {
        return ProductVariant::query()->create($attributes);
    }

    public function updateVariant(int|string $variantId, array $attributes): ProductVariant
    {
        $variant = ProductVariant::query()->findOrFail($variantId);
        $variant->fill($attributes)->save();

        return $variant->load(['unit', 'barcodes']);
    }

    public function findVariantOrFail(int|string $variantId): ProductVariant
    {
        return ProductVariant::query()->with(['product', 'unit', 'barcodes', 'images'])->findOrFail($variantId);
    }

    public function findVariantByBarcode(string $barcode): ?ProductVariant
    {
        $record = ProductBarcode::query()
            ->with(['variant.unit', 'variant.product'])
            ->where('barcode', $barcode)
            ->first();

        return $record?->variant;
    }

    public function addBarcode(array $attributes): ProductBarcode
    {
        return ProductBarcode::query()->create($attributes);
    }

    public function addImage(array $attributes): ResourceLink
    {
        return DB::transaction(function () use ($attributes) {
            // Serialize even the first attachment, when no link exists to lock
            // and a nullable variant_id would bypass a MySQL unique index.
            Product::query()->lockForUpdate()->findOrFail($attributes['product_id']);
            $existing = ResourceLink::query()
                ->where('product_id', $attributes['product_id'])
                ->where('variant_id', $attributes['variant_id'] ?? null)
                ->where('resource_id', $attributes['resource_id'])
                ->lockForUpdate()->first();

            return $existing ?? ResourceLink::query()->create($attributes);
        }, 3);
    }

    public function upsertBranchProduct(int $branchId, int $variantId, array $attributes): BranchProduct
    {
        return BranchProduct::query()->updateOrCreate(
            ['branch_id' => $branchId, 'variant_id' => $variantId],
            $attributes
        );
    }

    public function createBranchPrice(array $attributes): BranchPrice
    {
        return BranchPrice::query()->create($attributes);
    }

    public function paginateBranchVariants(int $branchId, array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return ProductVariant::query()
            ->with(['product.brand', 'product.categories', 'product.images', 'unit', 'barcodes'])
            ->where('status', 'active')
            ->whereHas('product', fn ($pq) => $pq->where('status', 'active')
                ->when(! empty($filters['category_id']), function ($cq) use ($filters) {
                    $catId = (int) $filters['category_id'];
                    $cq->whereHas('categories', fn ($sub) => $sub->where('categories.id', $catId));
                }))
            ->whereHas('branchProducts', fn ($bp) => $bp->where('branch_id', $branchId)->where('is_active', true))
            ->when(! empty($filters['q']), function ($q) use ($filters) {
                $term = (string) $filters['q'];
                $q->where(function ($sub) use ($term) {
                    $sub->where('name', 'like', "%{$term}%")
                        ->orWhere('sku', 'like', "%{$term}%")
                        ->orWhereHas('barcodes', fn ($bq) => $bq->where('barcode', $term));
                });
            })
            ->orderBy('name')
            ->paginate($perPage);
    }

    public function resolveEffectivePrice(int $branchId, ProductVariant $variant, ?CarbonInterface $at = null): int
    {
        $timestamp = $at ?? now();

        $branchPrice = BranchPrice::query()
            ->where('branch_id', $branchId)
            ->where('variant_id', $variant->id)
            ->where('starts_at', '<=', $timestamp)
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', $timestamp))
            ->orderByDesc('starts_at')
            ->first();

        return $branchPrice !== null ? (int) $branchPrice->price : (int) $variant->default_price;
    }

    public function calculateSellableAvailableQty(int $branchId, int $variantId): string
    {
        $balances = InventoryBalance::query()
            ->where('variant_id', $variantId)
            ->whereHas('stockLocation', fn ($q) => $q->where('branch_id', $branchId)
                ->where('is_sellable', true)
                ->where('status', 'active'))
            ->get(['on_hand_qty', 'reserved_qty']);

        $availableThousandths = 0;
        foreach ($balances as $balance) {
            $onHand = (int) round(((float) $balance->on_hand_qty) * 1000);
            $reserved = (int) round(((float) $balance->reserved_qty) * 1000);
            $availableThousandths += max(0, $onHand - $reserved);
        }

        return number_format($availableThousandths / 1000, 3, '.', '');
    }
}

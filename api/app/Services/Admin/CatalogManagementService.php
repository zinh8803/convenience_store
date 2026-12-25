<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\BranchPrice;
use App\Models\BranchProduct;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductBarcode;
use App\Models\ProductVariant;
use App\Models\ResourceLink;
use App\Models\Unit;
use App\Repositories\Contracts\BranchRepositoryInterface;
use App\Repositories\Contracts\CatalogRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CatalogManagementService
{
    public function __construct(
        private readonly CatalogRepositoryInterface $catalog,
        private readonly BranchRepositoryInterface $branches,
    ) {}

    public function listBrands(): Collection
    {
        return $this->catalog->listBrands(false);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createBrand(array $data): Brand
    {
        $data['status'] ??= 'active';

        return $this->catalog->createBrand($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateBrand(int|string $id, array $data): Brand
    {
        return $this->catalog->updateBrand($id, $data);
    }

    public function listCategories(): Collection
    {
        return $this->catalog->listCategories(false);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createCategory(array $data): Category
    {
        return $this->catalog->createCategory([
            'parent_id' => $data['parent_id'] ?? null,
            'name' => $data['name'],
            'slug' => $data['slug'],
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'status' => $data['status'] ?? 'active',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateCategory(int|string $id, array $data): Category
    {
        if (! empty($data['parent_id']) && (int) $data['parent_id'] === (int) $id) {
            throw ValidationException::withMessages([
                'parent_id' => ['Danh mục cha không được trỏ tới chính danh mục hiện tại.'],
            ]);
        }

        return $this->catalog->updateCategory($id, $data);
    }

    public function listUnits(): Collection
    {
        return $this->catalog->listUnits();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createUnit(array $data): Unit
    {
        return $this->catalog->createUnit([
            'code' => strtolower(trim((string) $data['code'])),
            'name' => $data['name'],
            'allows_fraction' => (bool) ($data['allows_fraction'] ?? false),
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateProducts(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->catalog->paginateProducts($filters, $perPage);
    }

    public function getProduct(int|string $productId): Product
    {
        /** @var Product $product */
        $product = $this->catalog->findOrFail($productId, ['brand', 'categories', 'variants.unit', 'variants.barcodes', 'images']);

        return $product;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createProduct(array $data): Product
    {
        return DB::transaction(function () use ($data): Product {
            /** @var Product $product */
            $product = $this->catalog->create([
                'brand_id' => $data['brand_id'] ?? null,
                'name' => $data['name'],
                'slug' => $data['slug'],
                'specifications' => $data['specifications'] ?? null,
                'description' => $data['description'] ?? null,
                'status' => $data['status'] ?? 'active',
            ]);

            if (! empty($data['category_ids']) && is_array($data['category_ids'])) {
                $product->categories()->sync($data['category_ids']);
            }

            if (! empty($data['variants']) && is_array($data['variants'])) {
                foreach ($data['variants'] as $variantPayload) {
                    $this->createVariantForProduct($product, $variantPayload);
                }
            }

            return $product->load(['brand', 'categories', 'variants.unit', 'variants.barcodes', 'images']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateProduct(int|string $productId, array $data): Product
    {
        return DB::transaction(function () use ($productId, $data): Product {
            /** @var Product $product */
            $product = $this->catalog->findOrFail($productId, [], true);

            /** @var Product $updated */
            $updated = $this->catalog->update($product, array_intersect_key($data, array_flip([
                'brand_id',
                'name',
                'slug',
                'specifications', 'description',
                'status',
            ])));

            if (array_key_exists('category_ids', $data) && is_array($data['category_ids'])) {
                $updated->categories()->sync($data['category_ids']);
            }

            return $updated->load(['brand', 'categories', 'variants.unit', 'variants.barcodes', 'images']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createVariant(int|string $productId, array $data): ProductVariant
    {
        /** @var Product $product */
        $product = $this->catalog->findOrFail($productId);

        return DB::transaction(fn (): ProductVariant => $this->createVariantForProduct($product, $data));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateVariant(int|string $variantId, array $data): ProductVariant
    {
        $variant = $this->catalog->findVariantOrFail($variantId);
        $trackLot = array_key_exists('track_lot', $data) ? (bool) $data['track_lot'] : $variant->track_lot;
        $trackExpiry = array_key_exists('track_expiry', $data) ? (bool) $data['track_expiry'] : $variant->track_expiry;

        if ($trackExpiry && ! $trackLot) {
            throw ValidationException::withMessages([
                'track_expiry' => ['SKU theo dõi hạn dùng (track_expiry=true) bắt buộc phải bật track_lot=true.'],
            ]);
        }

        return $this->catalog->updateVariant($variant->id, $data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addBarcode(int|string $variantId, array $data): ProductBarcode
    {
        return DB::transaction(function () use ($variantId, $data): ProductBarcode {
            $variant = $this->catalog->findVariantOrFail($variantId);
            $isPrimary = (bool) ($data['is_primary'] ?? false);

            if ($isPrimary) {
                ProductBarcode::query()->where('variant_id', $variant->id)->update(['is_primary' => false]);
            }

            return $this->catalog->addBarcode([
                'variant_id' => $variant->id,
                'barcode' => trim((string) $data['barcode']),
                'is_primary' => $isPrimary,
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addImage(int|string $productId, array $data): ResourceLink
    {
        /** @var Product $product */
        $product = $this->catalog->findOrFail($productId);

        if (! empty($data['variant_id'])) {
            $variant = $this->catalog->findVariantOrFail($data['variant_id']);
            if ((int) $variant->product_id !== (int) $product->id) {
                throw ValidationException::withMessages([
                    'variant_id' => ['SKU của ảnh phải thuộc đúng sản phẩm đang thao tác.'],
                ]);
            }
        }

        return $this->catalog->addImage([
            'product_id' => $product->id,
            'variant_id' => $data['variant_id'] ?? null,
            'resource_id' => $data['resource_id'],
            'alt_text' => $data['alt_text'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function configureBranchProduct(int|string $branchId, int|string $variantId, array $data): BranchProduct
    {
        $branch = $this->branches->findOrFail($branchId);
        $variant = $this->catalog->findVariantOrFail($variantId);

        return $this->catalog->upsertBranchProduct((int) $branch->id, (int) $variant->id, [
            'is_active' => (bool) $data['is_active'],
            ...array_intersect_key($data, array_flip(['reorder_point', 'safety_stock'])),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function scheduleBranchPrice(int|string $branchId, int|string $variantId, array $data, int $createdBy): BranchPrice
    {
        return DB::transaction(function () use ($branchId, $variantId, $data, $createdBy): BranchPrice {
            $branch = $this->branches->findOrFail($branchId, [], true);
            $variant = $this->catalog->findVariantOrFail($variantId);

            $startsAt = Carbon::parse($data['starts_at'])->setTimezone(config('app.timezone'));
            $endsAt = empty($data['ends_at']) ? null : Carbon::parse($data['ends_at'])->setTimezone(config('app.timezone'));
            if (! empty($data['replace_current'])) {
                BranchPrice::where('branch_id', $branch->id)->where('variant_id', $variant->id)
                    ->whereNull('ends_at')->where('starts_at', '<', $startsAt)->update(['ends_at' => $startsAt]);
            }

            $overlapping = BranchPrice::query()
                ->where('branch_id', $branch->id)
                ->where('variant_id', $variant->id)
                ->where(function ($q) use ($startsAt, $endsAt) {
                    if ($endsAt !== null) {
                        $q->where('starts_at', '<', $endsAt);
                    }
                    $q->where(fn ($sub) => $sub->whereNull('ends_at')->orWhere('ends_at', '>', $startsAt));
                })
                ->lockForUpdate()
                ->exists();

            if ($overlapping) {
                throw ValidationException::withMessages([
                    'starts_at' => ['Khoảng hiệu lực giá [starts_at, ends_at) bị chồng lấp với bảng giá hiện có tại chi nhánh.'],
                ]);
            }

            return $this->catalog->createBranchPrice([
                'branch_id' => $branch->id,
                'variant_id' => $variant->id,
                'price' => (int) $data['price'],
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'created_by' => $createdBy,
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function createVariantForProduct(Product $product, array $data): ProductVariant
    {
        $trackLot = (bool) ($data['track_lot'] ?? false);
        $trackExpiry = (bool) ($data['track_expiry'] ?? false);

        if ($trackExpiry && ! $trackLot) {
            throw ValidationException::withMessages([
                'track_expiry' => ['SKU theo dõi hạn dùng (track_expiry=true) bắt buộc phải bật track_lot=true.'],
            ]);
        }

        $variant = $this->catalog->createVariant([
            'product_id' => $product->id,
            'sku' => strtoupper(trim((string) $data['sku'])),
            'name' => $data['name'],
            'unit_id' => (int) $data['unit_id'],
            'default_price' => (int) $data['default_price'],
            'track_lot' => $trackLot,
            'track_expiry' => $trackExpiry,
            'status' => $data['status'] ?? 'active',
        ]);

        if (! empty($data['barcode'])) {
            $this->catalog->addBarcode([
                'variant_id' => $variant->id,
                'barcode' => trim((string) $data['barcode']),
                'is_primary' => true,
            ]);
        }

        return $variant->load(['unit', 'barcodes']);
    }
}

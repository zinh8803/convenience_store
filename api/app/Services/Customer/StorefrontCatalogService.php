<?php

declare(strict_types=1);

namespace App\Services\Customer;

use App\Models\Branch;
use App\Models\ProductVariant;
use App\Repositories\Contracts\BranchRepositoryInterface;
use App\Repositories\Contracts\CatalogRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class StorefrontCatalogService
{
    public function __construct(
        private readonly BranchRepositoryInterface $branches,
        private readonly CatalogRepositoryInterface $catalog,
    ) {}

    public function findBranches(?float $lat = null, ?float $lng = null): Collection
    {
        $branches = $this->branches->listActiveBranches();

        if ($lat !== null && $lng !== null) {
            foreach ($branches as $branch) {
                /** @var Branch $branch */
                if ($branch->latitude !== null && $branch->longitude !== null) {
                    $branch->setAttribute(
                        'distance_km',
                        round($this->haversineKm($lat, $lng, (float) $branch->latitude, (float) $branch->longitude), 3)
                    );
                } else {
                    $branch->setAttribute('distance_km', null);
                }
            }

            return $branches->sortBy(fn (Branch $b) => $b->getAttribute('distance_km') ?? INF)->values();
        }

        return $branches;
    }

    public function listActiveCategories(): Collection
    {
        return $this->catalog->listCategories(true);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateBranchSkus(int|string $branchId, array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $branch = $this->branches->findOrFail($branchId);
        $paginator = $this->catalog->paginateBranchVariants((int) $branch->id, $filters, $perPage);
        $now = now();

        $paginator->getCollection()->transform(function (ProductVariant $variant) use ($branch, $now): ProductVariant {
            $variant->setAttribute('effective_price_vnd', $this->catalog->resolveEffectivePrice((int) $branch->id, $variant, $now));
            $variant->setAttribute('available_qty', $this->catalog->calculateSellableAvailableQty((int) $branch->id, $variant->id));

            return $variant;
        });

        return $paginator;
    }

    public function getBranchSkuDetail(int|string $branchId, int|string $variantId): ProductVariant
    {
        $branch = $this->branches->findOrFail($branchId);
        $variant = $this->catalog->findVariantOrFail($variantId);
        $variant->loadMissing('product.images');

        $variant->setAttribute('effective_price_vnd', $this->catalog->resolveEffectivePrice((int) $branch->id, $variant));
        $variant->setAttribute('available_qty', $this->catalog->calculateSellableAvailableQty((int) $branch->id, $variant->id));

        return $variant;
    }

    private function haversineKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadiusKm = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return 2 * $earthRadiusKm * asin(min(1.0, sqrt($a)));
    }
}

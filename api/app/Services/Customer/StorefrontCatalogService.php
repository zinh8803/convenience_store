<?php

declare(strict_types=1);

namespace App\Services\Customer;

use App\Models\Branch;
use App\Models\BranchPrice;
use App\Models\BranchProduct;
use App\Models\InventoryBalance;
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
        $defaultFee = CartAndCheckoutService::defaultDeliveryFee();
        foreach ($branches as $branch) {
            $override = $branch->settings->firstWhere('key', 'delivery.flat_fee_vnd');
            $branch->setAttribute('fee_vnd', (int) ($override?->value_json ?? $defaultFee));
        }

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
        abort_unless($branch->status === 'active', 404);
        $paginator = $this->catalog->paginateBranchVariants((int) $branch->id, $filters, $perPage);
        $now = now();

        $variants = $paginator->getCollection();
        $ids = $variants->modelKeys();
        $prices = BranchPrice::where('branch_id', $branchId)->whereIn('variant_id', $ids)
            ->where('starts_at', '<=', $now)->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', $now))
            ->orderByDesc('starts_at')->orderByDesc('id')->get()->unique('variant_id')->keyBy('variant_id');
        $safety = BranchProduct::where('branch_id', $branchId)->whereIn('variant_id', $ids)->pluck('safety_stock', 'variant_id');
        $balances = InventoryBalance::whereIn('variant_id', $ids)->whereHas('stockLocation', fn ($q) => $q->where('branch_id', $branchId)
            ->where('is_sellable', true)->where('status', 'active'))->get()->groupBy('variant_id');
        foreach ($variants as $variant) {
            $variant->setAttribute('effective_price_vnd', (int) ($prices->get($variant->id)?->price ?? $variant->default_price));
            if ($variant->track_lot || $variant->track_expiry) {
                $qty = $this->catalog->calculateSellableAvailableQty((int) $branchId, $variant->id);
            } else {
                $available = $balances->get($variant->id, collect())->sum(fn ($balance) => max(0, $balance->on_hand_qty - $balance->reserved_qty));
                $qty = number_format(max(0, $available - ($safety[$variant->id] ?? 0)), 3, '.', '');
            }
            $variant->setAttribute('available_qty', $qty);
        }

        return $paginator;
    }

    public function getBranchSkuDetail(int|string $branchId, int|string $variantId): ProductVariant
    {
        $branch = $this->branches->findOrFail($branchId);
        abort_unless($branch->status === 'active', 404);
        $variant = $this->catalog->findVariantOrFail($variantId);
        abort_unless($variant->status === 'active' && $variant->product?->status === 'active'
            && $variant->branchProducts()->where('branch_id', $branchId)->where('is_active', true)->exists(), 404);
        $variant->loadMissing('product.images', 'product.categories', 'product.brand', 'unit', 'barcodes');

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

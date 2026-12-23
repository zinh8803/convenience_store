<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\InventoryBalance;
use App\Models\InventoryDocument;
use App\Models\InventoryDocumentItem;
use App\Models\InventoryLot;
use App\Models\InventoryLotBalance;
use App\Models\InventoryMovement;
use App\Models\StockCount;
use App\Models\StockReservation;
use App\Models\StockTransfer;
use App\Repositories\Contracts\InventoryRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class InventoryRepository extends BaseRepository implements InventoryRepositoryInterface
{
    public function __construct(InventoryBalance $model)
    {
        parent::__construct($model);
    }

    public function paginateBalances(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return InventoryBalance::query()
            ->when($filters['allowed_branches'] ?? null, fn ($q, $ids) => $q->whereHas('stockLocation', fn ($location) => $location->whereIn('branch_id', $ids)))
            ->with(['stockLocation.branch', 'variant.unit', 'lotBalances.lot'])
            ->when(! empty($filters['stock_location_id']), fn ($q) => $q->where('stock_location_id', (int) $filters['stock_location_id']))
            ->when(! empty($filters['branch_id']), function ($q) use ($filters) {
                $branchId = (int) $filters['branch_id'];
                $q->whereHas('stockLocation', fn ($sq) => $sq->where('branch_id', $branchId));
            })
            ->when(! empty($filters['variant_id']), fn ($q) => $q->where('variant_id', (int) $filters['variant_id']))
            ->latest('id')
            ->paginate($perPage);
    }

    public function getOrCreateLockedBalance(int $stockLocationId, int $variantId): InventoryBalance
    {
        $balance = InventoryBalance::query()
            ->where('stock_location_id', $stockLocationId)
            ->where('variant_id', $variantId)
            ->lockForUpdate()
            ->first();

        if ($balance !== null) {
            return $balance;
        }

        InventoryBalance::query()->create([
            'stock_location_id' => $stockLocationId,
            'variant_id' => $variantId,
            'on_hand_qty' => '0.000',
            'reserved_qty' => '0.000',
        ]);

        return InventoryBalance::query()
            ->where('stock_location_id', $stockLocationId)
            ->where('variant_id', $variantId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    public function getOrCreateLockedLotBalance(int $inventoryBalanceId, int $lotId): InventoryLotBalance
    {
        $lotBalance = InventoryLotBalance::query()
            ->where('inventory_balance_id', $inventoryBalanceId)
            ->where('lot_id', $lotId)
            ->lockForUpdate()
            ->first();

        if ($lotBalance !== null) {
            return $lotBalance;
        }

        InventoryLotBalance::query()->create([
            'inventory_balance_id' => $inventoryBalanceId,
            'lot_id' => $lotId,
            'on_hand_qty' => '0.000',
            'reserved_qty' => '0.000',
        ]);

        return InventoryLotBalance::query()
            ->where('inventory_balance_id', $inventoryBalanceId)
            ->where('lot_id', $lotId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    public function findSellableBalancesForBranch(int $branchId, int $variantId, bool $lockForUpdate = false): Collection
    {
        $query = InventoryBalance::query()
            ->with(['lotBalances.lot'])
            ->where('variant_id', $variantId)
            ->whereHas('stockLocation', fn ($q) => $q->where('branch_id', $branchId)
                ->where('is_sellable', true)
                ->where('status', 'active'))
            ->orderBy('id');

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->get();
    }

    public function upsertLot(int $variantId, string $lotCode, array $attributes): InventoryLot
    {
        return InventoryLot::query()->updateOrCreate(
            ['variant_id' => $variantId, 'lot_code' => $lotCode],
            $attributes
        );
    }

    public function paginateDocuments(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return InventoryDocument::query()
            ->when($filters['allowed_branches'] ?? null, fn ($q, $ids) => $q->whereIn('branch_id', $ids))
            ->with(['branch', 'supplier', 'items.variant', 'items.lot'])
            ->when(! empty($filters['branch_id']), fn ($q) => $q->where('branch_id', (int) $filters['branch_id']))
            ->when(! empty($filters['type']), fn ($q) => $q->where('type', $filters['type']))
            ->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->latest('id')
            ->paginate($perPage);
    }

    public function createDocument(array $attributes): InventoryDocument
    {
        return InventoryDocument::query()->create($attributes);
    }

    public function createDocumentItem(array $attributes): InventoryDocumentItem
    {
        return InventoryDocumentItem::query()->create($attributes);
    }

    public function findDocumentOrFail(int|string $id, bool $lockForUpdate = false): InventoryDocument
    {
        $query = InventoryDocument::query()->with(['branch', 'supplier', 'items.variant', 'items.lot']);
        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->findOrFail($id);
    }

    public function recordMovement(array $attributes): InventoryMovement
    {
        return InventoryMovement::query()->create($attributes);
    }

    public function createReservation(array $attributes): StockReservation
    {
        return StockReservation::query()->create($attributes);
    }

    public function listActiveReservationsForOrder(int $orderId, bool $lockForUpdate = false): Collection
    {
        $query = StockReservation::query()
            ->where('status', 'active')
            ->whereHas('orderItem', fn ($q) => $q->where('order_id', $orderId));

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->get();
    }

    public function paginateTransfers(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return StockTransfer::query()
            ->when($filters['allowed_branches'] ?? null, function ($q, $ids) {
                $local = fn ($location) => $location->whereIn('branch_id', $ids);
                $q->where(fn ($either) => $either->whereHas('fromLocation', $local)->orWhereHas('toLocation', $local));
            })
            ->with(['fromLocation:id,branch_id,name', 'fromLocation.branch:id,name,code',
                'toLocation:id,branch_id,name', 'toLocation.branch:id,name,code',
                'items.variant:id,sku,name,unit_id', 'items.variant.unit:id,name,allows_fraction', 'items.lot:id,lot_code,expires_at', 'events' => fn ($q) => $q->orderBy('id'), 'events.actor:id,name'])
            ->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->latest('id')
            ->paginate($perPage);
    }

    public function createTransfer(array $attributes): StockTransfer
    {
        return StockTransfer::query()->create($attributes);
    }

    public function findTransferOrFail(int|string $id, bool $lockForUpdate = false): StockTransfer
    {
        $query = StockTransfer::query()->with(['fromLocation', 'toLocation', 'items.variant', 'items.lot']);
        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->findOrFail($id);
    }

    public function paginateStockCounts(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return StockCount::query()
            ->when($filters['allowed_branches'] ?? null, fn ($q, $ids) => $q->whereHas('stockLocation', fn ($location) => $location->whereIn('branch_id', $ids)))
            ->with(['stockLocation.branch', 'items.variant', 'items.lot', 'adjustmentDocument'])
            ->when(! empty($filters['stock_location_id']), fn ($q) => $q->where('stock_location_id', (int) $filters['stock_location_id']))
            ->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->latest('id')
            ->paginate($perPage);
    }

    public function createStockCount(array $attributes): StockCount
    {
        return StockCount::query()->create($attributes);
    }

    public function findStockCountOrFail(int|string $id, bool $lockForUpdate = false): StockCount
    {
        $query = StockCount::query()->with(['stockLocation', 'items.variant', 'items.lot']);
        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->findOrFail($id);
    }
}

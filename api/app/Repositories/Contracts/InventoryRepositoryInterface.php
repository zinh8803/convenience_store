<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\InventoryBalance;
use App\Models\InventoryDocument;
use App\Models\InventoryDocumentItem;
use App\Models\InventoryLot;
use App\Models\InventoryLotBalance;
use App\Models\InventoryMovement;
use App\Models\StockCount;
use App\Models\StockReservation;
use App\Models\StockTransfer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface InventoryRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateBalances(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function getOrCreateLockedBalance(int $stockLocationId, int $variantId): InventoryBalance;

    public function getOrCreateLockedLotBalance(int $inventoryBalanceId, int $lotId): InventoryLotBalance;

    public function findSellableBalancesForBranch(int $branchId, int $variantId, bool $lockForUpdate = false): Collection;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function upsertLot(int $variantId, string $lotCode, array $attributes): InventoryLot;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateDocuments(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createDocument(array $attributes): InventoryDocument;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createDocumentItem(array $attributes): InventoryDocumentItem;

    public function findDocumentOrFail(int|string $id, bool $lockForUpdate = false): InventoryDocument;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function recordMovement(array $attributes): InventoryMovement;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createReservation(array $attributes): StockReservation;

    public function listActiveReservationsForOrder(int $orderId, bool $lockForUpdate = false): Collection;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateTransfers(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createTransfer(array $attributes): StockTransfer;

    public function findTransferOrFail(int|string $id, bool $lockForUpdate = false): StockTransfer;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateStockCounts(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createStockCount(array $attributes): StockCount;

    public function findStockCountOrFail(int|string $id, bool $lockForUpdate = false): StockCount;
}

<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\SupplierProduct;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface SupplierRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateSuppliers(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function upsertSupplierProduct(int $supplierId, int $variantId, array $attributes): SupplierProduct;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginatePurchaseOrders(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createPurchaseOrder(array $attributes): PurchaseOrder;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createPurchaseOrderItem(array $attributes): PurchaseOrderItem;

    public function findPurchaseOrderOrFail(int|string $id, bool $lockForUpdate = false): PurchaseOrder;
}

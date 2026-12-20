<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Models\SupplierProduct;
use App\Repositories\Contracts\SupplierRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class SupplierRepository extends BaseRepository implements SupplierRepositoryInterface
{
    public function __construct(Supplier $model)
    {
        parent::__construct($model);
    }

    public function paginateSuppliers(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->query()
            ->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->when(! empty($filters['q']), function ($q) use ($filters) {
                $term = (string) $filters['q'];
                $q->where(fn ($sub) => $sub->where('name', 'like', "%{$term}%")
                    ->orWhere('code', 'like', "%{$term}%"));
            })
            ->orderBy('name')
            ->paginate($perPage);
    }

    public function upsertSupplierProduct(int $supplierId, int $variantId, array $attributes): SupplierProduct
    {
        return SupplierProduct::query()->updateOrCreate(
            ['supplier_id' => $supplierId, 'variant_id' => $variantId],
            $attributes
        );
    }

    public function paginatePurchaseOrders(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return PurchaseOrder::query()
            ->with(['branch', 'supplier', 'items.variant'])
            ->when(! empty($filters['branch_id']), fn ($q) => $q->where('branch_id', (int) $filters['branch_id']))
            ->when(! empty($filters['supplier_id']), fn ($q) => $q->where('supplier_id', (int) $filters['supplier_id']))
            ->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->latest('id')
            ->paginate($perPage);
    }

    public function createPurchaseOrder(array $attributes): PurchaseOrder
    {
        return PurchaseOrder::query()->create($attributes);
    }

    public function createPurchaseOrderItem(array $attributes): PurchaseOrderItem
    {
        return PurchaseOrderItem::query()->create($attributes);
    }

    public function findPurchaseOrderOrFail(int|string $id, bool $lockForUpdate = false): PurchaseOrder
    {
        $query = PurchaseOrder::query()->with(['branch', 'supplier', 'items.variant']);
        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->findOrFail($id);
    }
}

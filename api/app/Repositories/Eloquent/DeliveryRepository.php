<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\CodCollection;
use App\Models\CodSettlement;
use App\Models\CodSettlementItem;
use App\Models\Delivery;
use App\Models\DeliveryAssignment;
use App\Models\DeliveryEvent;
use App\Repositories\Contracts\DeliveryRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class DeliveryRepository extends BaseRepository implements DeliveryRepositoryInterface
{
    public function __construct(Delivery $model)
    {
        parent::__construct($model);
    }

    public function paginateDeliveries(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->query()
            ->with(['order.branch', 'order.addresses', 'assignments.branchUser.user', 'codCollections.settlementItem.codSettlement'])
            ->when(isset($filters['assigned_staff']), fn ($q) => $q->where(fn ($scope) => $scope->where(fn ($legacy) => $legacy->whereNull('shipper_shift_id')->whereHas('assignments', fn ($a) => $a->whereNull('ended_at')->whereIn('branch_user_id', $filters['assigned_staff'])))->orWhereHas('order', fn ($o) => $o->whereIn('branch_id', $filters['dispatch_branches'] ?? []))))
            ->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->when(! empty($filters['branch_id']), function ($q) use ($filters) {
                $branchId = (int) $filters['branch_id'];
                $q->whereHas('order', fn ($oq) => $oq->where('branch_id', $branchId));
            })
            ->latest('id')
            ->paginate($perPage);
    }

    public function findDeliveryOrFail(int|string $deliveryId, bool $lockForUpdate = false): Delivery
    {
        $query = $this->query()->with(['order.branch', 'order.addresses', 'assignments.branchUser.user', 'events', 'codCollections']);
        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->findOrFail($deliveryId);
    }

    public function createAssignment(array $attributes): DeliveryAssignment
    {
        return DeliveryAssignment::query()->create($attributes);
    }

    public function recordEvent(array $attributes): DeliveryEvent
    {
        return DeliveryEvent::query()->create($attributes);
    }

    public function createCodCollection(array $attributes): CodCollection
    {
        return CodCollection::query()->create($attributes);
    }

    public function paginateCodSettlements(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return CodSettlement::query()
            ->with(['branch', 'shipperBranchUser.user', 'items.codCollection'])
            ->when(! empty($filters['branch_id']), fn ($q) => $q->where('branch_id', (int) $filters['branch_id']))
            ->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->latest('id')
            ->paginate($perPage);
    }

    public function createCodSettlement(array $attributes): CodSettlement
    {
        return CodSettlement::query()->create($attributes);
    }

    public function createCodSettlementItem(array $attributes): CodSettlementItem
    {
        return CodSettlementItem::query()->create($attributes);
    }
}

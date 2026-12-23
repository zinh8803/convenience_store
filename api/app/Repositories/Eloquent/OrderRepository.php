<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\IdempotencyRecord;
use App\Models\Order;
use App\Models\OrderAddress;
use App\Models\OrderAdjustment;
use App\Models\OrderItem;
use App\Models\OrderReturn;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\ReturnItem;
use App\Repositories\Contracts\OrderRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class OrderRepository extends BaseRepository implements OrderRepositoryInterface
{
    public function __construct(Order $model)
    {
        parent::__construct($model);
    }

    public function paginateOrders(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->query()
            ->with(['branch', 'customer', 'items.reservations.lot', 'payments.refunds', 'delivery', 'supportRequests'])
            ->when(! empty($filters['customer_id']), fn ($query) => $query->with(['addresses', 'statusHistory', 'returns.items', 'items.variant.unit']))
            ->when(isset($filters['allowed_branches']), fn ($q) => $q->whereIn('branch_id', $filters['allowed_branches']))
            ->when(! empty($filters['branch_id']), fn ($q) => $q->where('branch_id', (int) $filters['branch_id']))
            ->when(! empty($filters['customer_id']), fn ($q) => $q->where('customer_id', (int) $filters['customer_id']))
            ->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->when(! empty($filters['channel']), fn ($q) => $q->where('channel', $filters['channel']))
            ->when(! empty($filters['q']), function ($q) use ($filters) {
                $term = (string) $filters['q'];
                $q->where('order_number', 'like', "%{$term}%");
            })
            ->latest('placed_at')
            ->paginate($perPage);
    }

    public function findOrderDetailOrFail(int|string $orderId, bool $lockForUpdate = false): Order
    {
        $query = $this->query()->with([
            'branch',
            'customer',
            'items.variant.unit',
            'addresses',
            'adjustments',
            'statusHistory',
            'payments.refunds',
            'returns.items',
            'delivery.assignments.branchUser.user',
            'delivery.events',
        ]);

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->findOrFail($orderId);
    }

    public function createOrderItem(array $attributes): OrderItem
    {
        return OrderItem::query()->create($attributes);
    }

    public function createOrderAddress(array $attributes): OrderAddress
    {
        return OrderAddress::query()->create($attributes);
    }

    public function createOrderAdjustment(array $attributes): OrderAdjustment
    {
        return OrderAdjustment::query()->create($attributes);
    }

    public function recordStatusHistory(array $attributes): OrderStatusHistory
    {
        return OrderStatusHistory::query()->create($attributes);
    }

    public function createPayment(array $attributes): Payment
    {
        return Payment::query()->create($attributes);
    }

    public function findPaymentOrFail(int|string $paymentId, bool $lockForUpdate = false): Payment
    {
        $query = Payment::query()->with(['order', 'refunds']);
        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->findOrFail($paymentId);
    }

    public function createRefund(array $attributes): Refund
    {
        return Refund::query()->create($attributes);
    }

    public function paginateReturns(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return OrderReturn::query()
            ->with(['order.payments', 'receivingBranch', 'items.orderItem', 'refunds'])
            ->when(! empty($filters['order_id']), fn ($q) => $q->where('order_id', (int) $filters['order_id']))
            ->when(! empty($filters['receiving_branch_id']), fn ($q) => $q->where('receiving_branch_id', (int) $filters['receiving_branch_id']))
            ->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->when(! empty($filters['customer_id']), function ($q) use ($filters) {
                $customerId = (int) $filters['customer_id'];
                $q->whereHas('order', fn ($oq) => $oq->where('customer_id', $customerId));
            })
            ->latest('id')
            ->paginate($perPage);
    }

    public function createReturn(array $attributes): OrderReturn
    {
        return OrderReturn::query()->create($attributes);
    }

    public function createReturnItem(array $attributes): ReturnItem
    {
        return ReturnItem::query()->create($attributes);
    }

    public function findReturnOrFail(int|string $returnId, bool $lockForUpdate = false): OrderReturn
    {
        $query = OrderReturn::query()->with(['order.items', 'order.payments.refunds', 'receivingBranch', 'items.orderItem']);
        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->findOrFail($returnId);
    }

    public function findIdempotencyRecord(string $scopeKey, string $operation, string $idempotencyKey): ?IdempotencyRecord
    {
        return IdempotencyRecord::query()
            ->where('scope_key', $scopeKey)
            ->where('operation', $operation)
            ->where('idempotency_key', $idempotencyKey)
            ->where('expires_at', '>', now())
            ->first();
    }

    public function saveIdempotencyRecord(array $attributes): IdempotencyRecord
    {
        return IdempotencyRecord::query()->create($attributes);
    }
}

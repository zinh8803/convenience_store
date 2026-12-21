<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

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
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface OrderRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateOrders(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function findOrderDetailOrFail(int|string $orderId, bool $lockForUpdate = false): Order;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createOrderItem(array $attributes): OrderItem;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createOrderAddress(array $attributes): OrderAddress;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createOrderAdjustment(array $attributes): OrderAdjustment;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function recordStatusHistory(array $attributes): OrderStatusHistory;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createPayment(array $attributes): Payment;

    public function findPaymentOrFail(int|string $paymentId, bool $lockForUpdate = false): Payment;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createRefund(array $attributes): Refund;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateReturns(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createReturn(array $attributes): OrderReturn;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createReturnItem(array $attributes): ReturnItem;

    public function findReturnOrFail(int|string $returnId, bool $lockForUpdate = false): OrderReturn;

    public function findIdempotencyRecord(string $scopeKey, string $operation, string $idempotencyKey): ?IdempotencyRecord;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function saveIdempotencyRecord(array $attributes): IdempotencyRecord;
}

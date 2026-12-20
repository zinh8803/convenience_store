<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\CodCollection;
use App\Models\CodSettlement;
use App\Models\CodSettlementItem;
use App\Models\Delivery;
use App\Models\DeliveryAssignment;
use App\Models\DeliveryEvent;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface DeliveryRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateDeliveries(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function findDeliveryOrFail(int|string $deliveryId, bool $lockForUpdate = false): Delivery;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createAssignment(array $attributes): DeliveryAssignment;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function recordEvent(array $attributes): DeliveryEvent;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createCodCollection(array $attributes): CodCollection;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateCodSettlements(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createCodSettlement(array $attributes): CodSettlement;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createCodSettlementItem(array $attributes): CodSettlementItem;
}

<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Coupon;
use App\Models\CouponRedemption;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface PromotionRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginatePromotions(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    /**
     * @param  array<int, array<string, mixed>>  $windows
     */
    public function replaceTimeWindows(int $promotionId, array $windows): Collection;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateCoupons(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createCoupon(array $attributes): Coupon;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateCoupon(int|string $id, array $attributes): Coupon;

    public function findActiveCouponByCode(string $code, bool $lockForUpdate = false): ?Coupon;

    public function countRedeemedOrReserved(int $couponId, ?int $customerId = null): int;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function recordRedemption(array $attributes): CouponRedemption;
}

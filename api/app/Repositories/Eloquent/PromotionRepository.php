<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Promotion;
use App\Models\PromotionTimeWindow;
use App\Repositories\Contracts\PromotionRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class PromotionRepository extends BaseRepository implements PromotionRepositoryInterface
{
    public function __construct(Promotion $model)
    {
        parent::__construct($model);
    }

    public function paginatePromotions(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->query()
            ->with(['timeWindows', 'branches', 'variants', 'categories', 'membershipTiers', 'coupons'])
            ->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->when(! empty($filters['type']), fn ($q) => $q->where('type', $filters['type']))
            ->orderBy('priority')
            ->latest('id')
            ->paginate($perPage);
    }

    public function replaceTimeWindows(int $promotionId, array $windows): Collection
    {
        PromotionTimeWindow::query()->where('promotion_id', $promotionId)->delete();

        foreach ($windows as $window) {
            PromotionTimeWindow::query()->create([
                'promotion_id' => $promotionId,
                'weekday' => (int) $window['weekday'],
                'starts_at_local' => $window['starts_at_local'],
                'ends_at_local' => $window['ends_at_local'],
                'ends_next_day' => (bool) ($window['ends_next_day'] ?? false),
            ]);
        }

        return PromotionTimeWindow::query()
            ->where('promotion_id', $promotionId)
            ->orderBy('weekday')
            ->orderBy('starts_at_local')
            ->get();
    }

    public function paginateCoupons(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return Coupon::query()
            ->with('promotion')
            ->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->when(! empty($filters['promotion_id']), fn ($q) => $q->where('promotion_id', (int) $filters['promotion_id']))
            ->latest('id')
            ->paginate($perPage);
    }

    public function createCoupon(array $attributes): Coupon
    {
        return Coupon::query()->create($attributes);
    }

    public function updateCoupon(int|string $id, array $attributes): Coupon
    {
        $coupon = Coupon::query()->findOrFail($id);
        $coupon->fill($attributes)->save();

        return $coupon->load('promotion');
    }

    public function findActiveCouponByCode(string $code, bool $lockForUpdate = false): ?Coupon
    {
        $normalized = strtoupper(trim($code));
        $query = Coupon::query()
            ->with(['promotion.branches', 'promotion.variants', 'promotion.categories', 'promotion.membershipTiers', 'promotion.timeWindows'])
            ->where('code', $normalized)
            ->where('status', 'active');

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    public function countRedeemedOrReserved(int $couponId, ?int $customerId = null): int
    {
        return CouponRedemption::query()
            ->where('coupon_id', $couponId)
            ->whereIn('status', ['redeemed', 'reserved'])
            ->when($customerId !== null, fn ($q) => $q->where('customer_id', $customerId))
            // Under MySQL REPEATABLE READ a plain count can predate the wait
            // for the coupon lock. Checkout needs a current read. Quotes stay non-locking.
            ->when((new CouponRedemption)->getConnection()->transactionLevel() > 0,
                fn ($query) => $query->lockForUpdate())
            ->count();
    }

    public function recordRedemption(array $attributes): CouponRedemption
    {
        return CouponRedemption::query()->create($attributes);
    }
}

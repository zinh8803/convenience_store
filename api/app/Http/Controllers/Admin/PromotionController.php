<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ApiController;
use App\Http\Requests\Admin\StoreCouponRequest;
use App\Http\Requests\Admin\StorePromotionRequest;
use App\Http\Requests\Admin\UpdatePromotionRequest;
use App\Http\Resources\Admin\CouponResource;
use App\Http\Resources\Admin\PromotionResource;
use App\Services\Admin\PromotionAndCrmService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PromotionController extends ApiController
{
    public function __construct(
        private readonly PromotionAndCrmService $promotionService,
    ) {}

    public function promotions(Request $request): JsonResponse
    {
        $paginator = $this->promotionService->paginatePromotions(
            $request->only(['status', 'type']),
            (int) $request->integer('per_page', 20)
        );

        return $this->paginated($paginator, PromotionResource::class);
    }

    public function storePromotion(StorePromotionRequest $request): JsonResponse
    {
        $promotion = $this->promotionService->createPromotion($request->validated());

        return $this->created(new PromotionResource($promotion));
    }

    public function updatePromotion(UpdatePromotionRequest $request, string $id): JsonResponse
    {
        $promotion = $this->promotionService->updatePromotion($id, $request->validated());

        return $this->ok(new PromotionResource($promotion));
    }

    public function coupons(Request $request): JsonResponse
    {
        $paginator = $this->promotionService->paginateCoupons(
            $request->only(['status', 'promotion_id']),
            (int) $request->integer('per_page', 20)
        );

        return $this->paginated($paginator, CouponResource::class);
    }

    public function storeCoupon(StoreCouponRequest $request): JsonResponse
    {
        $coupon = $this->promotionService->createCoupon($request->validated());

        return $this->created(new CouponResource($coupon));
    }

    public function updateCoupon(Request $request, string $id): JsonResponse
    {
        $data = $request->validate([
            'usage_limit' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:2147483647'],
            'usage_limit_per_customer' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:2147483647'],
            'status' => ['sometimes', 'in:active,inactive'],
        ]);
        abort_unless($data, 422, 'Cần chọn trạng thái hoặc hạn mức.');

        return $this->ok(new CouponResource($this->promotionService->updateCoupon($id, $data)));
    }

    public function destroyCoupon(string $id): Response
    {
        $this->promotionService->removeCoupon($id);

        return $this->noContent();
    }

    public function destroyPromotion(string $id): Response
    {
        $this->promotionService->removePromotion($id);

        return $this->noContent();
    }
}

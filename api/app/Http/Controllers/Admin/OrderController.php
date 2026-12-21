<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ApiController;
use App\Http\Requests\Admin\AssignShipperRequest;
use App\Http\Requests\Admin\StoreCodSettlementRequest;
use App\Http\Requests\Admin\StoreRefundRequest;
use App\Http\Requests\Admin\TransitionOrderStatusRequest;
use App\Http\Resources\Admin\DeliveryResource;
use App\Http\Resources\Admin\OrderResource;
use App\Http\Resources\Admin\OrderReturnResource;
use App\Services\Admin\OrderManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends ApiController
{
    public function __construct(
        private readonly OrderManagementService $orderService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->orderService->paginateOrders(
            $request->only(['branch_id', 'customer_id', 'status', 'channel', 'q']) + [
                'allowed_branches' => $request->attributes->get('allowed_branches'),
            ],
            (int) $request->integer('per_page', 20)
        );

        return $this->paginated($paginator, OrderResource::class);
    }

    public function show(string $id): JsonResponse
    {
        return $this->ok(new OrderResource($this->orderService->getOrderDetail($id)));
    }

    public function transitionStatus(TransitionOrderStatusRequest $request, string $id): JsonResponse
    {
        $order = $this->orderService->transitionOrderStatus(
            $id,
            (string) $request->validated('status'),
            $request->validated('reason'),
            $this->requireUserId($request)
        );

        return $this->ok(new OrderResource($order));
    }

    public function returns(Request $request): JsonResponse
    {
        $paginator = $this->orderService->paginateReturns(
            $request->only(['order_id', 'receiving_branch_id', 'status']),
            (int) $request->integer('per_page', 20)
        );

        return $this->paginated($paginator, OrderReturnResource::class);
    }

    public function approveReturn(Request $request, string $id): JsonResponse
    {
        $orderReturn = $this->orderService->approveReturn($id, $this->requireUserId($request));

        return $this->ok(new OrderReturnResource($orderReturn));
    }

    public function storeRefund(StoreRefundRequest $request): JsonResponse
    {
        $refund = $this->orderService->createRefund($request->validated(), $this->requireUserId($request));

        return $this->created($refund);
    }

    public function deliveries(Request $request): JsonResponse
    {
        $paginator = $this->orderService->paginateDeliveries(
            $request->only(['branch_id', 'status']),
            (int) $request->integer('per_page', 20)
        );

        return $this->paginated($paginator, DeliveryResource::class);
    }

    public function assignShipper(AssignShipperRequest $request, string $deliveryId): JsonResponse
    {
        $delivery = $this->orderService->assignShipper(
            $deliveryId,
            (int) $request->validated('branch_user_id'),
            $this->requireUserId($request)
        );

        return $this->ok(new DeliveryResource($delivery));
    }

    public function storeCodSettlement(StoreCodSettlementRequest $request): JsonResponse
    {
        $settlement = $this->orderService->createCodSettlement($request->validated(), $this->requireUserId($request));

        return $this->created($settlement);
    }
}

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
use App\Models\BranchUser;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\Payment;
use App\Models\OrderSupportRequest;
use App\Services\Admin\OrderManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

    public function answer(Request $request, string $id): JsonResponse
    {
        $data = $request->validate(['request_id' => 'required|integer', 'reply' => 'required|string|max:500']);
        $updated = OrderSupportRequest::where('order_id', $id)->whereKey($data['request_id'])->whereNull('reply')
            ->update(['reply' => $data['reply'], 'answered_by' => $this->requireUserId($request)]);
        abort_unless($updated, 409, 'Yêu cầu không tồn tại hoặc đã được trả lời.');

        return $this->ok(['id' => $id]);
    }

    public function pack(Request $request, string $id): JsonResponse
    {
        return DB::transaction(function () use ($request, $id) {
            $updated = Order::whereKey($id)->where('status', 'preparing')->whereNull('packed_at')
                ->update(['packed_at' => now(), 'packed_by' => $this->requireUserId($request)]);
            abort_unless($updated, 409, 'Đơn đã đóng gói hoặc chưa trong bước soạn hàng.');

            Delivery::where('order_id', $id)->where('status', 'pending')->update(['status' => 'offered', 'offered_at' => now(), 'version' => DB::raw('version+1')]);

            return $this->ok(['id' => $id]);
        });
    }

    public function proof(string $id): StreamedResponse
    {
        $path = OrderReturn::findOrFail($id)->proof_path;
        abort_unless($path, 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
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
        $cashAtCounter = Payment::whereKey($request->validated('payment_id'))->where('method', 'cash')
            ->whereHas('order', fn ($q) => $q->where('channel', 'pos'))->exists();
        abort_if($cashAtCounter, 422, 'Vui lòng hoàn tiền mặt tại quầy POS để ghi vào sổ quỹ của ca.');

        $refund = $this->orderService->createRefund($request->validated(), $this->requireUserId($request), $request->header('Idempotency-Key'));

        return $this->created($refund);
    }

    public function staff(Request $request): JsonResponse
    {
        $request->validate(['branch_id' => 'required|integer|min:1']);

        return $this->ok(BranchUser::onDuty()->where('branch_id', $request->integer('branch_id'))->whereHas('roles', fn ($q) => $q->where('roles.code', 'shipper'))->with('user:id,name')->get()->map(fn ($s) => ['id' => (string) $s->id, 'name' => $s->user->name]));
    }

    public function deliveries(Request $request): JsonResponse
    {
        $paginator = $this->orderService->paginateDeliveries(
            $request->only(['branch_id', 'status']) + ['dispatch_branches' => $request->attributes->get('dispatch_branches'), 'assigned_staff' => $request->attributes->get('assigned_staff')],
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

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\ApiController;
use App\Http\Requests\Customer\CancelOrderRequest;
use App\Http\Requests\Customer\CreateReturnRequest;
use App\Http\Requests\Customer\PlaceOrderRequest;
use App\Http\Resources\Customer\CustomerOrderResource;
use App\Http\Resources\Customer\CustomerReturnResource;
use App\Models\Order;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Services\Customer\CartAndCheckoutService;
use App\Services\Customer\CustomerAuthAndProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class OrderController extends ApiController
{
    public function __construct(
        private readonly CartAndCheckoutService $checkoutService,
        private readonly CustomerAuthAndProfileService $profileService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $customer = $this->profileService->getOrEnsureCustomerProfile($this->requireUser($request));
        $paginator = $this->checkoutService->paginateMyOrders(
            (int) $customer->id,
            (int) $request->integer('per_page', 20)
        );

        return $this->paginated($paginator, CustomerOrderResource::class);
    }

    public function store(PlaceOrderRequest $request): JsonResponse
    {
        $user = $this->requireUser($request);
        $customer = $this->profileService->getOrEnsureCustomerProfile($user);
        $idempotencyKey = $request->header('Idempotency-Key');

        $data = $request->validated();
        unset($data['channel']);
        if ($request->attributes->get('customer_mobile')) {
            abort_unless(is_string($idempotencyKey) && trim($idempotencyKey) !== '', 422, 'Thiếu mã yêu cầu.');
            $data['channel'] = 'customer_app';
            $data['quote_token'] = $request->validate(['quote_token' => 'required|string|max:4096'])['quote_token'];
        }
        $order = $this->checkoutService->placeOrder(
            (int) $customer->id,
            (int) $user->id,
            $data,
            is_string($idempotencyKey) ? $idempotencyKey : null
        );

        return $this->created(new CustomerOrderResource($order));
    }

    public function lookup(Request $request, OrderRepositoryInterface $orders): JsonResponse
    {
        $key = $request->header('Idempotency-Key');
        abort_unless(is_string($key) && trim($key) !== '', 422);
        $customer = $this->profileService->getOrEnsureCustomerProfile($this->requireUser($request));
        $record = $orders->findIdempotencyRecord("customer:{$customer->id}", 'orders.create', $key);
        abort_unless($record?->resource_id && Order::whereKey($record->resource_id)->where('customer_id', $customer->id)->exists(), 404);

        return $this->ok(['id' => (string) $record->resource_id])->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $customer = $this->profileService->getOrEnsureCustomerProfile($this->requireUser($request));
        $order = $this->checkoutService->getMyOrder((int) $customer->id, $id);

        return $this->ok(new CustomerOrderResource($order));
    }

    public function cancel(CancelOrderRequest $request, string $id): JsonResponse
    {
        $user = $this->requireUser($request);
        $customer = $this->profileService->getOrEnsureCustomerProfile($user);

        $order = $this->checkoutService->cancelMyOrder(
            (int) $customer->id,
            (int) $user->id,
            $id,
            $request->validated('reason')
        );

        return $this->ok(new CustomerOrderResource($order));
    }

    public function support(Request $request, string $id): JsonResponse
    {
        $customer = $this->profileService->getOrEnsureCustomerProfile($this->requireUser($request));
        $text = $request->validate(['message' => 'required|string|max:500'])['message'];

        return DB::transaction(function () use ($customer, $id, $text) {
            $order = Order::where('customer_id', $customer->id)->lockForUpdate()->findOrFail($id);
            abort_if($order->supportRequests()->whereNull('reply')->exists(), 409, 'Đơn đã có yêu cầu đang chờ trả lời.');

            return $this->created($order->supportRequests()->create(['message' => $text]));
        });
    }

    public function requestReturn(CreateReturnRequest $request): JsonResponse
    {
        $user = $this->requireUser($request);
        $customer = $this->profileService->getOrEnsureCustomerProfile($user);

        $proof = $request->file('proof')?->store('return-proof', 'local');
        abort_if($proof === false, 500, 'Không thể lưu bằng chứng.');
        try {
            $return = $this->checkoutService->requestReturn((int) $customer->id, (int) $user->id,
                $request->validated() + ['proof_path' => $proof]);
        } catch (\Throwable $error) {
            if ($proof) {
                Storage::disk('local')->delete($proof);
            }
            throw $error;
        }

        return $this->created(new CustomerReturnResource($return));
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\ApiController;
use App\Http\Requests\Customer\CancelOrderRequest;
use App\Http\Requests\Customer\CreateReturnRequest;
use App\Http\Requests\Customer\PlaceOrderRequest;
use App\Http\Resources\Customer\CustomerOrderResource;
use App\Http\Resources\Customer\CustomerReturnResource;
use App\Services\Customer\CartAndCheckoutService;
use App\Services\Customer\CustomerAuthAndProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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

        $order = $this->checkoutService->placeOrder(
            (int) $customer->id,
            (int) $user->id,
            $request->validated(),
            is_string($idempotencyKey) ? $idempotencyKey : null
        );

        return $this->created(new CustomerOrderResource($order));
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

    public function requestReturn(CreateReturnRequest $request): JsonResponse
    {
        $user = $this->requireUser($request);
        $customer = $this->profileService->getOrEnsureCustomerProfile($user);

        $return = $this->checkoutService->requestReturn(
            (int) $customer->id,
            (int) $user->id,
            $request->validated()
        );

        return $this->created(new CustomerReturnResource($return));
    }
}

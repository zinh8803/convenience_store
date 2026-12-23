<?php

declare(strict_types=1);

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\ApiController;
use App\Http\Requests\Customer\CartQuoteRequest;
use App\Http\Requests\Customer\OpenCartRequest;
use App\Http\Requests\Customer\UpdateCartItemRequest;
use App\Http\Resources\Customer\CartResource;
use App\Services\Customer\CartAndCheckoutService;
use App\Services\Customer\CustomerAuthAndProfileService;
use App\Services\Customer\MobileQuote;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends ApiController
{
    public function __construct(
        private readonly CartAndCheckoutService $cartService,
        private readonly CustomerAuthAndProfileService $profileService,
    ) {}

    public function open(OpenCartRequest $request): JsonResponse
    {
        $customer = $this->profileService->getOrEnsureCustomerProfile($this->requireUser($request));
        $cart = $this->cartService->openOrGetCart((int) $customer->id, (int) $request->validated('branch_id'));

        return $this->created(new CartResource($cart));
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $customer = $this->profileService->getOrEnsureCustomerProfile($this->requireUser($request));
        $cart = $this->cartService->getCartForCustomer((int) $customer->id, $id);

        return $this->ok(new CartResource($cart));
    }

    public function putItem(UpdateCartItemRequest $request, string $id, string $skuId): JsonResponse
    {
        $customer = $this->profileService->getOrEnsureCustomerProfile($this->requireUser($request));
        if ($request->attributes->get('customer_mobile')) {
            $request->validate(['version' => 'required|integer|min:1']);
        }
        $cart = $this->cartService->setLineQuantity(
            (int) $customer->id,
            $id,
            $skuId,
            (float) $request->validated('quantity'), $request->validated()
        );

        return $this->ok(new CartResource($cart));
    }

    public function quote(CartQuoteRequest $request, string $id): JsonResponse
    {
        $customer = $this->profileService->getOrEnsureCustomerProfile($this->requireUser($request));
        $quote = $this->cartService->calculateQuote((int) $customer->id, $id, $request->validated());

        if ($request->attributes->get('customer_mobile')) {
            $quote['quote_token'] = MobileQuote::issue($customer->id, $id, $request->validated(), $quote);
        }
        unset($quote['automatic'],$quote['coupon_amount'],$quote['coupon'], $quote['lines']);

        return $this->ok($quote);
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\ApiController;
use App\Http\Requests\Customer\StoreCustomerAddressRequest;
use App\Http\Requests\Customer\UpdateCustomerAddressRequest;
use App\Http\Requests\Customer\UpdateCustomerProfileRequest;
use App\Http\Resources\Customer\CustomerAddressResource;
use App\Http\Resources\Customer\CustomerProfileResource;
use App\Http\Resources\Customer\NotificationResource;
use App\Services\Customer\CustomerAddressService;
use App\Services\Customer\CustomerAuthAndProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ProfileAndAddressController extends ApiController
{
    public function __construct(
        private readonly CustomerAuthAndProfileService $profileService,
        private readonly CustomerAddressService $addressService,
    ) {}

    public function showProfile(Request $request): JsonResponse
    {
        $customer = $this->profileService->getOrEnsureCustomerProfile($this->requireUser($request));

        return $this->ok(new CustomerProfileResource($customer));
    }

    public function updateProfile(UpdateCustomerProfileRequest $request): JsonResponse
    {
        $customer = $this->profileService->updateProfile($this->requireUser($request), $request->validated());

        return $this->ok(new CustomerProfileResource($customer));
    }

    public function listAddresses(Request $request): JsonResponse
    {
        $customer = $this->profileService->getOrEnsureCustomerProfile($this->requireUser($request));
        $addresses = $this->addressService->listAddresses((int) $customer->id);

        return $this->ok(CustomerAddressResource::collection($addresses));
    }

    public function storeAddress(StoreCustomerAddressRequest $request): JsonResponse
    {
        $customer = $this->profileService->getOrEnsureCustomerProfile($this->requireUser($request));
        $address = $this->addressService->createAddress((int) $customer->id, $request->validated());

        return $this->created(new CustomerAddressResource($address));
    }

    public function updateAddress(UpdateCustomerAddressRequest $request, string $id): JsonResponse
    {
        $customer = $this->profileService->getOrEnsureCustomerProfile($this->requireUser($request));
        $address = $this->addressService->updateAddress((int) $customer->id, $id, $request->validated());

        return $this->ok(new CustomerAddressResource($address));
    }

    public function setDefaultAddress(Request $request, string $id): JsonResponse
    {
        $customer = $this->profileService->getOrEnsureCustomerProfile($this->requireUser($request));
        $address = $this->addressService->setDefaultAddress((int) $customer->id, $id);

        return $this->ok(new CustomerAddressResource($address));
    }

    public function destroyAddress(Request $request, string $id): Response
    {
        $customer = $this->profileService->getOrEnsureCustomerProfile($this->requireUser($request));
        $this->addressService->deleteAddress((int) $customer->id, $id);

        return $this->noContent();
    }

    public function notifications(Request $request): JsonResponse
    {
        $paginator = $this->profileService->paginateNotifications(
            $this->requireUserId($request),
            (int) $request->integer('per_page', 20)
        );

        return $this->paginated($paginator, NotificationResource::class);
    }

    public function markNotificationRead(Request $request, string $id): JsonResponse
    {
        $notification = $this->profileService->markNotificationRead($this->requireUserId($request), $id);

        return $this->ok(new NotificationResource($notification));
    }
}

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
use App\Models\PushDevice;
use App\Services\Customer\CustomerAddressService;
use App\Services\Customer\CustomerAuthAndProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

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

    public function preferences(Request $request): JsonResponse
    {
        $user = $this->requireUserId($request);
        $table = DB::table('customer_notification_preferences');
        if ($request->isMethod('PATCH')) {
            $data = $request->validate(['transactions' => 'required|boolean', 'marketing' => 'required|boolean']);
            $table->upsert([['user_id' => $user, 'updated_at' => now()] + $data], ['user_id'], ['transactions', 'marketing', 'updated_at']);
        }
        $row = $table->where('user_id', $user)->first();

        return $this->ok(['transactions' => (bool) ($row->transactions ?? true), 'marketing' => (bool) ($row->marketing ?? false)]);
    }

    public function device(Request $request): JsonResponse
    {
        abort_unless($request->attributes->get('customer_mobile'), 403);
        $data = $request->validate(['platform' => 'required|in:android,ios', 'token' => 'present|nullable|string|max:180']);

        return DB::transaction(function () use ($request, $data) {
            $session = $request->user()->authSessions()->whereNull('revoked_at')->lockForUpdate()->findOrFail($request->attributes->get('auth_session_id'));
            $session->pushDevices()->whereNull('disabled_at')->update(['disabled_at' => now()]);
            $session->device_identifier = null;
            if ($data['token']) {
                $hash = hash('sha256', $data['platform'].':'.$data['token']);
                PushDevice::whereHas('authSession', fn ($q) => $q->where('device_identifier', $hash))->whereNull('disabled_at')->update(['disabled_at' => now()]);
                $session->device_identifier = $hash;
                $session->pushDevices()->create(['provider' => 'native', 'platform' => $data['platform'], 'push_token' => Crypt::encryptString($data['token']), 'last_seen_at' => now()]);
            }
            $session->save();

            return $this->ok(['enabled' => (bool) $data['token']]);
        });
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

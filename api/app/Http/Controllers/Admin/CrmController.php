<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ApiController;
use App\Http\Requests\Admin\AdjustLoyaltyPointsRequest;
use App\Http\Requests\Admin\StoreCustomerNoteRequest;
use App\Http\Requests\Admin\StoreCustomerTagRequest;
use App\Http\Requests\Admin\StoreMembershipTierRequest;
use App\Http\Requests\Admin\SyncCustomerTagsRequest;
use App\Http\Resources\Admin\CustomerResource;
use App\Services\Admin\PromotionAndCrmService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CrmController extends ApiController
{
    public function __construct(
        private readonly PromotionAndCrmService $crmService,
    ) {}

    public function customers(Request $request): JsonResponse
    {
        $paginator = $this->crmService->paginateCustomers(
            $request->only(['status', 'tag_id', 'q']),
            (int) $request->integer('per_page', 20)
        );

        return $this->paginated($paginator, CustomerResource::class);
    }

    public function showCustomer(string $id): JsonResponse
    {
        return $this->ok(new CustomerResource($this->crmService->getCustomer($id)));
    }

    public function membershipTiers(): JsonResponse
    {
        return $this->ok($this->crmService->listMembershipTiers());
    }

    public function storeMembershipTier(StoreMembershipTierRequest $request): JsonResponse
    {
        return $this->created($this->crmService->createMembershipTier($request->validated()));
    }

    public function tags(): JsonResponse
    {
        return $this->ok($this->crmService->listCustomerTags());
    }

    public function storeTag(StoreCustomerTagRequest $request): JsonResponse
    {
        return $this->created($this->crmService->createCustomerTag($request->validated()));
    }

    public function syncCustomerTags(SyncCustomerTagsRequest $request, string $customerId): JsonResponse
    {
        $customer = $this->crmService->syncCustomerTags($customerId, $request->validated('tag_ids'));

        return $this->ok(new CustomerResource($customer));
    }

    public function storeCustomerNote(StoreCustomerNoteRequest $request, string $customerId): JsonResponse
    {
        $note = $this->crmService->addCustomerNote(
            $customerId,
            $request->validated(),
            $this->requireUserId($request)
        );

        return $this->created($note);
    }

    public function adjustLoyaltyPoints(AdjustLoyaltyPointsRequest $request, string $customerId): JsonResponse
    {
        $entry = $this->crmService->adjustCustomerLoyaltyPoints(
            $customerId,
            (int) $request->validated('points_delta'),
            $this->requireUserId($request)
        );

        return $this->created($entry);
    }
}

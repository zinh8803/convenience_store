<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\CustomerNote;
use App\Models\CustomerTag;
use App\Repositories\Contracts\CustomerRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class CustomerRepository extends BaseRepository implements CustomerRepositoryInterface
{
    public function __construct(Customer $model)
    {
        parent::__construct($model);
    }

    public function paginateCustomers(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->query()
            ->with(['user', 'membership.membershipTier', 'loyaltyAccount', 'tags'])
            ->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->when(! empty($filters['tag_id']), function ($q) use ($filters) {
                $tagId = (int) $filters['tag_id'];
                $q->whereHas('tags', fn ($tq) => $tq->where('customer_tags.id', $tagId));
            })
            ->when(! empty($filters['q']), function ($q) use ($filters) {
                $term = (string) $filters['q'];
                $q->where(fn ($sub) => $sub->where('full_name', 'like', "%{$term}%")
                    ->orWhere('customer_code', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%"));
            })
            ->latest('id')
            ->paginate($perPage);
    }

    public function findByUserId(int $userId, bool $lockForUpdate = false): ?Customer
    {
        $query = $this->query()
            ->with(['membership.membershipTier', 'loyaltyAccount', 'addresses'])
            ->where('user_id', $userId);

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    public function listAddresses(int $customerId): Collection
    {
        return CustomerAddress::query()
            ->where('customer_id', $customerId)
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->get();
    }

    public function findAddressForCustomerOrFail(int $customerId, int|string $addressId): CustomerAddress
    {
        return CustomerAddress::query()
            ->where('customer_id', $customerId)
            ->findOrFail($addressId);
    }

    public function createAddress(array $attributes): CustomerAddress
    {
        return CustomerAddress::query()->create($attributes);
    }

    public function updateAddress(CustomerAddress $address, array $attributes): CustomerAddress
    {
        $address->fill($attributes)->save();

        return $address->refresh();
    }

    public function clearDefaultAddresses(int $customerId): void
    {
        CustomerAddress::query()
            ->where('customer_id', $customerId)
            ->where('is_default', true)
            ->update(['is_default' => false]);
    }

    public function listTags(): Collection
    {
        return CustomerTag::query()->orderBy('name')->get();
    }

    public function createTag(array $attributes): CustomerTag
    {
        return CustomerTag::query()->create($attributes);
    }

    public function listNotesForCustomer(int $customerId, ?int $branchId = null): Collection
    {
        return CustomerNote::query()
            ->with(['author', 'branch'])
            ->where('customer_id', $customerId)
            ->when($branchId !== null, function ($q) use ($branchId) {
                $q->where(fn ($sub) => $sub->where('visibility', 'global')
                    ->orWhere('branch_id', $branchId));
            })
            ->latest('created_at')
            ->get();
    }

    public function createNote(array $attributes): CustomerNote
    {
        return CustomerNote::query()->create($attributes);
    }
}

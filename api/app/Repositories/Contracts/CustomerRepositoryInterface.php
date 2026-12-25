<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\CustomerNote;
use App\Models\CustomerTag;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface CustomerRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateCustomers(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function findByUserId(int $userId, bool $lockForUpdate = false): ?Customer;

    public function listAddresses(int $customerId): Collection;

    public function findAddressForCustomerOrFail(int $customerId, int|string $addressId): CustomerAddress;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createAddress(array $attributes): CustomerAddress;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateAddress(CustomerAddress $address, array $attributes): CustomerAddress;

    public function clearDefaultAddresses(int $customerId): void;

    public function listTags(): Collection;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createTag(array $attributes): CustomerTag;

    public function listNotesForCustomer(int $customerId, ?int $branchId = null): Collection;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createNote(array $attributes): CustomerNote;
}

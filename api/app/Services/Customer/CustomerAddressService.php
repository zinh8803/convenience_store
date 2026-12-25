<?php

declare(strict_types=1);

namespace App\Services\Customer;

use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Repositories\Contracts\CustomerRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class CustomerAddressService
{
    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
    ) {}

    public function listAddresses(int $customerId): Collection
    {
        return $this->customers->listAddresses($customerId);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createAddress(int $customerId, array $data): CustomerAddress
    {
        return DB::transaction(function () use ($customerId, $data): CustomerAddress {
            /** @var Customer $customer */
            $customer = $this->customers->findOrFail($customerId, [], true);
            $existingCount = $this->customers->listAddresses($customer->id)->count();
            $isDefault = $existingCount === 0 ? true : (bool) ($data['is_default'] ?? false);

            if ($isDefault) {
                $this->customers->clearDefaultAddresses($customer->id);
            }

            return $this->customers->createAddress([
                'customer_id' => $customer->id,
                'recipient_name' => $data['recipient_name'],
                'phone' => $data['phone'],
                'address_line' => $data['address_line'],
                'administrative_area' => $data['administrative_area'],
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'is_default' => $isDefault,
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateAddress(int $customerId, int|string $addressId, array $data): CustomerAddress
    {
        return DB::transaction(function () use ($customerId, $addressId, $data): CustomerAddress {
            $this->customers->findOrFail($customerId, [], true);
            $address = $this->customers->findAddressForCustomerOrFail($customerId, $addressId);

            if (! empty($data['is_default'])) {
                $this->customers->clearDefaultAddresses($customerId);
            }

            return $this->customers->updateAddress($address, array_intersect_key($data, array_flip([
                'recipient_name',
                'phone',
                'address_line',
                'administrative_area',
                'latitude',
                'longitude',
                'is_default',
            ])));
        });
    }

    public function setDefaultAddress(int $customerId, int|string $addressId): CustomerAddress
    {
        return DB::transaction(function () use ($customerId, $addressId): CustomerAddress {
            $this->customers->findOrFail($customerId, [], true);
            $address = $this->customers->findAddressForCustomerOrFail($customerId, $addressId);

            $this->customers->clearDefaultAddresses($customerId);

            return $this->customers->updateAddress($address, ['is_default' => true]);
        });
    }

    public function deleteAddress(int $customerId, int|string $addressId): void
    {
        DB::transaction(function () use ($customerId, $addressId): void {
            $this->customers->findOrFail($customerId, [], true);
            $address = $this->customers->findAddressForCustomerOrFail($customerId, $addressId);
            $wasDefault = $address->is_default;
            $address->delete();

            if ($wasDefault) {
                $next = $this->customers->listAddresses($customerId)->first();
                if ($next !== null) {
                    $this->customers->updateAddress($next, ['is_default' => true]);
                }
            }
        });
    }
}

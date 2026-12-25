<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\CustomerMembership;
use App\Models\LoyaltyAccount;
use App\Models\LoyaltyEntry;
use App\Models\MembershipHistory;
use App\Models\MembershipTier;
use Illuminate\Database\Eloquent\Collection;

interface MembershipRepositoryInterface extends BaseRepositoryInterface
{
    public function listTiers(bool $onlyActive = false): Collection;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createTier(array $attributes): MembershipTier;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateTier(int|string $id, array $attributes): MembershipTier;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function upsertCustomerMembership(int $customerId, array $attributes): CustomerMembership;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function recordMembershipHistory(array $attributes): MembershipHistory;

    public function getOrCreateLockedLoyaltyAccount(int $customerId): LoyaltyAccount;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function recordLoyaltyEntry(array $attributes): LoyaltyEntry;
}

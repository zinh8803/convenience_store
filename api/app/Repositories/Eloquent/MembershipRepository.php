<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\CustomerMembership;
use App\Models\LoyaltyAccount;
use App\Models\LoyaltyEntry;
use App\Models\MembershipHistory;
use App\Models\MembershipTier;
use App\Repositories\Contracts\MembershipRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class MembershipRepository extends BaseRepository implements MembershipRepositoryInterface
{
    public function __construct(MembershipTier $model)
    {
        parent::__construct($model);
    }

    public function listTiers(bool $onlyActive = false): Collection
    {
        return MembershipTier::query()
            ->when($onlyActive, fn ($q) => $q->where('status', 'active'))
            ->orderBy('rank')
            ->get();
    }

    public function createTier(array $attributes): MembershipTier
    {
        return MembershipTier::query()->create($attributes);
    }

    public function updateTier(int|string $id, array $attributes): MembershipTier
    {
        $tier = MembershipTier::query()->findOrFail($id);
        $tier->fill($attributes)->save();

        return $tier->refresh();
    }

    public function upsertCustomerMembership(int $customerId, array $attributes): CustomerMembership
    {
        return CustomerMembership::query()->updateOrCreate(
            ['customer_id' => $customerId],
            $attributes
        );
    }

    public function recordMembershipHistory(array $attributes): MembershipHistory
    {
        return MembershipHistory::query()->create($attributes);
    }

    public function getOrCreateLockedLoyaltyAccount(int $customerId): LoyaltyAccount
    {
        $account = LoyaltyAccount::query()
            ->where('customer_id', $customerId)
            ->lockForUpdate()
            ->first();

        if ($account !== null) {
            return $account;
        }

        LoyaltyAccount::query()->create([
            'customer_id' => $customerId,
            'points_balance' => 0,
            'reserved_points' => 0,
        ]);

        return LoyaltyAccount::query()
            ->where('customer_id', $customerId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    public function recordLoyaltyEntry(array $attributes): LoyaltyEntry
    {
        return LoyaltyEntry::query()->create($attributes);
    }
}

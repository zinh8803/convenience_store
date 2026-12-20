<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\AppSetting;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\CustomerNote;
use App\Models\CustomerTag;
use App\Models\LoyaltyEntry;
use App\Models\MembershipTier;
use App\Models\Promotion;
use App\Repositories\Contracts\CustomerRepositoryInterface;
use App\Repositories\Contracts\InfrastructureRepositoryInterface;
use App\Repositories\Contracts\MembershipRepositoryInterface;
use App\Repositories\Contracts\PromotionRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PromotionAndCrmService
{
    public function __construct(
        private readonly PromotionRepositoryInterface $promotions,
        private readonly CustomerRepositoryInterface $customers,
        private readonly MembershipRepositoryInterface $memberships,
        private readonly InfrastructureRepositoryInterface $infrastructure,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginatePromotions(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->promotions->paginatePromotions($filters, $perPage);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createPromotion(array $data): Promotion
    {
        return DB::transaction(function () use ($data): Promotion {
            /** @var Promotion $promotion */
            $promotion = $this->promotions->create([
                'name' => $data['name'],
                'type' => $data['type'],
                'discount_type' => $data['discount_type'],
                'discount_value' => number_format((float) $data['discount_value'], 6, '.', ''),
                'max_discount' => $data['max_discount'] ?? null,
                'min_order_amount' => $data['min_order_amount'] ?? null,
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'],
                'timezone' => $data['timezone'] ?? 'Asia/Ho_Chi_Minh',
                'priority' => (int) ($data['priority'] ?? 10),
                'stacking_group' => $data['stacking_group'] ?? null,
                'is_stackable' => (bool) ($data['is_stackable'] ?? false),
                'status' => $data['status'] ?? 'active',
            ]);

            $this->syncPromotionScopes($promotion, $data);

            return $promotion->load(['timeWindows', 'branches', 'variants', 'categories', 'membershipTiers']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updatePromotion(int|string $promotionId, array $data): Promotion
    {
        return DB::transaction(function () use ($promotionId, $data): Promotion {
            /** @var Promotion $promotion */
            $promotion = $this->promotions->findOrFail($promotionId, [], true);

            /** @var Promotion $updated */
            $updated = $this->promotions->update($promotion, array_intersect_key($data, array_flip([
                'name',
                'type',
                'discount_type',
                'discount_value',
                'max_discount',
                'min_order_amount',
                'starts_at',
                'ends_at',
                'timezone',
                'priority',
                'stacking_group',
                'is_stackable',
                'status',
            ])));

            $this->syncPromotionScopes($updated, $data);

            return $updated->load(['timeWindows', 'branches', 'variants', 'categories', 'membershipTiers']);
        });
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateCoupons(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->promotions->paginateCoupons($filters, $perPage);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createCoupon(array $data): Coupon
    {
        $this->promotions->findOrFail($data['promotion_id']);

        return $this->promotions->createCoupon([
            'promotion_id' => (int) $data['promotion_id'],
            'code' => strtoupper(trim((string) $data['code'])),
            'usage_limit' => $data['usage_limit'] ?? null,
            'usage_limit_per_customer' => $data['usage_limit_per_customer'] ?? null,
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
            'status' => $data['status'] ?? 'active',
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateCustomers(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->customers->paginateCustomers($filters, $perPage);
    }

    public function getCustomer(int|string $customerId): Customer
    {
        /** @var Customer $customer */
        $customer = $this->customers->findOrFail($customerId, [
            'user',
            'addresses',
            'membership.membershipTier',
            'membershipHistory',
            'loyaltyAccount.entries',
            'tags',
            'notes.author',
        ]);

        return $customer;
    }

    public function listMembershipTiers(): Collection
    {
        return $this->memberships->listTiers(false);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createMembershipTier(array $data): MembershipTier
    {
        return $this->memberships->createTier([
            'code' => strtolower(trim((string) $data['code'])),
            'name' => $data['name'],
            'rank' => (int) $data['rank'],
            'minimum_qualified_spend' => (int) $data['minimum_qualified_spend'],
            'status' => $data['status'] ?? 'active',
        ]);
    }

    public function listCustomerTags(): Collection
    {
        return $this->customers->listTags();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createCustomerTag(array $data): CustomerTag
    {
        return $this->customers->createTag([
            'name' => trim((string) $data['name']),
            'color' => $data['color'] ?? null,
        ]);
    }

    /**
     * @param  array<int, int|string>  $tagIds
     */
    public function syncCustomerTags(int|string $customerId, array $tagIds): Customer
    {
        /** @var Customer $customer */
        $customer = $this->customers->findOrFail($customerId);
        $customer->tags()->sync($tagIds);

        return $customer->load('tags');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addCustomerNote(int|string $customerId, array $data, int $authorId): CustomerNote
    {
        $customer = $this->customers->findOrFail($customerId);
        $visibility = $data['visibility'] ?? 'branch';

        if ($visibility === 'branch' && empty($data['branch_id'])) {
            throw ValidationException::withMessages([
                'branch_id' => ['Ghi chú có visibility=branch bắt buộc phải truyền branch_id.'],
            ]);
        }

        return $this->customers->createNote([
            'customer_id' => $customer->id,
            'branch_id' => $visibility === 'global' ? null : (int) $data['branch_id'],
            'author_id' => $authorId,
            'content' => $data['content'],
            'visibility' => $visibility,
        ]);
    }

    public function adjustCustomerLoyaltyPoints(int|string $customerId, int $pointsDelta, int $actorId): LoyaltyEntry
    {
        return DB::transaction(function () use ($customerId, $pointsDelta, $actorId): LoyaltyEntry {
            $customer = $this->customers->findOrFail($customerId);
            $account = $this->memberships->getOrCreateLockedLoyaltyAccount((int) $customer->id);

            $newBalance = (int) $account->points_balance + $pointsDelta;
            if ($newBalance < 0) {
                throw ValidationException::withMessages([
                    'points_delta' => ['Số dư điểm sau điều chỉnh không được âm.'],
                ]);
            }

            $account->fill(['points_balance' => $newBalance])->save();

            $entry = $this->memberships->recordLoyaltyEntry([
                'loyalty_account_id' => $account->id,
                'order_id' => null,
                'refund_id' => null,
                'type' => 'adjust',
                'points_delta' => $pointsDelta,
                'operation_key' => 'adjust:' . Str::uuid()->toString(),
                'occurred_at' => now(),
            ]);

            $this->infrastructure->recordAudit([
                'actor_id' => $actorId,
                'branch_id' => null,
                'action' => 'loyalty.adjusted',
                'entity_type' => 'loyalty_account',
                'entity_id' => (string) $account->id,
                'before_json' => null,
                'after_json' => ['points_delta' => $pointsDelta, 'points_balance' => $newBalance],
                'occurred_at' => now(),
            ]);

            return $entry;
        });
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateAuditLogs(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->infrastructure->paginateAuditLogs($filters, $perPage);
    }

    public function listAppSettings(): Collection
    {
        return $this->infrastructure->listAppSettings();
    }

    public function upsertAppSetting(string $key, mixed $value, int $actorId): AppSetting
    {
        return DB::transaction(function () use ($key, $value, $actorId): AppSetting {
            $setting = $this->infrastructure->upsertAppSetting($key, $value, $actorId);

            $this->infrastructure->recordAudit([
                'actor_id' => $actorId,
                'branch_id' => null,
                'action' => 'app_setting.updated',
                'entity_type' => 'app_setting',
                'entity_id' => (string) $setting->id,
                'before_json' => null,
                'after_json' => ['key' => $key, 'value' => $value],
                'occurred_at' => now(),
            ]);

            return $setting;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncPromotionScopes(Promotion $promotion, array $data): void
    {
        if (array_key_exists('branch_ids', $data) && is_array($data['branch_ids'])) {
            $promotion->branches()->sync($data['branch_ids']);
        }
        if (array_key_exists('variant_ids', $data) && is_array($data['variant_ids'])) {
            $promotion->variants()->sync($data['variant_ids']);
        }
        if (array_key_exists('category_ids', $data) && is_array($data['category_ids'])) {
            $promotion->categories()->sync($data['category_ids']);
        }
        if (array_key_exists('membership_tier_ids', $data) && is_array($data['membership_tier_ids'])) {
            $promotion->membershipTiers()->sync($data['membership_tier_ids']);
        }
        if (array_key_exists('time_windows', $data) && is_array($data['time_windows'])) {
            $this->promotions->replaceTimeWindows($promotion->id, $data['time_windows']);
        }
    }
}

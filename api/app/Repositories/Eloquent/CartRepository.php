<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\Cart;
use App\Models\CartItem;
use App\Repositories\Contracts\CartRepositoryInterface;

class CartRepository extends BaseRepository implements CartRepositoryInterface
{
    public function __construct(Cart $model)
    {
        parent::__construct($model);
    }

    public function findActiveForCustomer(int $customerId, ?int $branchId = null): ?Cart
    {
        return $this->query()
            ->with(['items.variant.unit', 'items.variant.product', 'branch'])
            ->where('customer_id', $customerId)
            ->where('status', 'active')
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->latest('id')
            ->first();
    }

    public function findCartWithItemsOrFail(int|string $cartId, bool $lockForUpdate = false): Cart
    {
        $query = $this->query()->with(['items.variant.unit', 'items.variant.product.categories', 'branch']);
        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->findOrFail($cartId);
    }

    public function upsertLineItem(int $cartId, int $variantId, string $quantity): CartItem
    {
        return CartItem::query()->updateOrCreate(
            ['cart_id' => $cartId, 'variant_id' => $variantId],
            ['quantity' => $quantity]
        );
    }

    public function removeLineItem(int $cartId, int $variantId): void
    {
        CartItem::query()
            ->where('cart_id', $cartId)
            ->where('variant_id', $variantId)
            ->delete();
    }
}

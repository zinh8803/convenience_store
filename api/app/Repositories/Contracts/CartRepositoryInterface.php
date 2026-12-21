<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Cart;
use App\Models\CartItem;

interface CartRepositoryInterface extends BaseRepositoryInterface
{
    public function findActiveForCustomer(int $customerId, ?int $branchId = null): ?Cart;

    public function findCartWithItemsOrFail(int|string $cartId, bool $lockForUpdate = false): Cart;

    public function upsertLineItem(int $cartId, int $variantId, string $quantity): CartItem;

    public function removeLineItem(int $cartId, int $variantId): void;
}

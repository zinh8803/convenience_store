<?php

declare(strict_types=1);

namespace App\Services\Customer;

use App\Models\AppSetting;
use App\Models\BranchSetting;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\ProductVariant;
use App\Repositories\Contracts\BranchRepositoryInterface;
use App\Repositories\Contracts\CartRepositoryInterface;
use App\Repositories\Contracts\CatalogRepositoryInterface;
use App\Repositories\Contracts\CustomerRepositoryInterface;
use App\Repositories\Contracts\DeliveryRepositoryInterface;
use App\Repositories\Contracts\InfrastructureRepositoryInterface;
use App\Repositories\Contracts\InventoryRepositoryInterface;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Repositories\Contracts\PromotionRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CartAndCheckoutService
{
    public function __construct(
        private readonly CartRepositoryInterface $carts,
        private readonly BranchRepositoryInterface $branches,
        private readonly CatalogRepositoryInterface $catalog,
        private readonly CustomerRepositoryInterface $customers,
        private readonly InventoryRepositoryInterface $inventory,
        private readonly PromotionRepositoryInterface $promotions,
        private readonly OrderRepositoryInterface $orders,
        private readonly DeliveryRepositoryInterface $deliveries,
        private readonly InfrastructureRepositoryInterface $infrastructure,
    ) {}

    public function openOrGetCart(int $customerId, int|string $branchId): Cart
    {
        $branch = $this->branches->findOrFail($branchId);
        $existing = $this->carts->findActiveForCustomer($customerId, (int) $branch->id);

        if ($existing !== null) {
            return $this->hydrateCartPricing($existing);
        }

        /** @var Cart $cart */
        $cart = $this->carts->create([
            'customer_id' => $customerId,
            'guest_token_hash' => null,
            'branch_id' => $branch->id,
            'status' => 'active',
            'expires_at' => now()->addDays(7),
        ]);

        return $this->hydrateCartPricing($this->carts->findCartWithItemsOrFail($cart->id));
    }

    public function getCartForCustomer(int $customerId, int|string $cartId): Cart
    {
        $cart = $this->carts->findCartWithItemsOrFail($cartId);

        if ((int) $cart->customer_id !== $customerId) {
            abort(403, 'Bạn không có quyền truy cập giỏ hàng này.');
        }

        return $this->hydrateCartPricing($cart);
    }

    public function setLineQuantity(int $customerId, int|string $cartId, int|string $variantId, float $quantity): Cart
    {
        return DB::transaction(function () use ($customerId, $cartId, $variantId, $quantity): Cart {
            $cart = $this->carts->findCartWithItemsOrFail($cartId, true);

            if ((int) $cart->customer_id !== $customerId || $cart->status !== 'active') {
                throw ValidationException::withMessages([
                    'cart_id' => ['Giỏ hàng không hợp lệ hoặc đã chuyển thành đơn.'],
                ]);
            }

            $variant = $this->catalog->findVariantOrFail($variantId);

            if ($quantity <= 0.0001) {
                $this->carts->removeLineItem($cart->id, $variant->id);
            } else {
                if (! $variant->unit->allows_fraction && abs($quantity - round($quantity)) > 0.0001) {
                    throw ValidationException::withMessages([
                        'quantity' => ["Đơn vị '{$variant->unit->name}' không cho phép nhập số lượng lẻ thập phân."],
                    ]);
                }

                $this->carts->upsertLineItem(
                    $cart->id,
                    $variant->id,
                    number_format($quantity, 3, '.', '')
                );
            }

            return $this->hydrateCartPricing($this->carts->findCartWithItemsOrFail($cart->id));
        });
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function calculateQuote(int $customerId, int|string $cartId, array $options = []): array
    {
        $cart = $this->getCartForCustomer($customerId, $cartId);

        if ($cart->items->isEmpty()) {
            throw ValidationException::withMessages([
                'cart_id' => ['Giỏ hàng đang trống, không thể báo giá.'],
            ]);
        }

        $now = now();
        $subtotal = 0;
        $lineSnapshots = [];

        foreach ($cart->items as $item) {
            /** @var ProductVariant $variant */
            $variant = $item->variant;
            $unitPrice = $this->catalog->resolveEffectivePrice((int) $cart->branch_id, $variant, $now);
            $lineRaw = (int) round(((float) $item->quantity) * $unitPrice);
            $subtotal += $lineRaw;

            $lineSnapshots[] = [
                'variant' => $variant,
                'quantity' => (string) $item->quantity,
                'unit_price' => $unitPrice,
                'raw_subtotal' => $lineRaw,
                'discount_amount' => 0,
            ];
        }

        $fulfillmentType = (string) ($options['fulfillment_type'] ?? 'delivery');
        $shippingFee = $fulfillmentType === 'delivery'
            ? $this->resolveBranchDeliveryFee((int) $cart->branch_id)
            : 0;

        $discountTotal = 0;
        $appliedCoupon = null;

        if (! empty($options['coupon_code'])) {
            $coupon = $this->promotions->findActiveCouponByCode((string) $options['coupon_code']);
            if ($coupon === null) {
                throw ValidationException::withMessages([
                    'coupon_code' => ['Mã giảm giá không tồn tại hoặc đã ngừng hoạt động.'],
                ]);
            }

            $discountTotal = $this->evaluateCouponDiscount($coupon, $customerId, (int) $cart->branch_id, $subtotal);
            $appliedCoupon = $coupon;

            // Proportionally allocate discount across order lines
            $allocated = 0;
            $lastIndex = count($lineSnapshots) - 1;
            foreach ($lineSnapshots as $idx => &$snap) {
                if ($idx === $lastIndex) {
                    $snap['discount_amount'] = max(0, $discountTotal - $allocated);
                } else {
                    $share = $subtotal > 0 ? (int) floor(($snap['raw_subtotal'] / $subtotal) * $discountTotal) : 0;
                    $snap['discount_amount'] = $share;
                    $allocated += $share;
                }
            }
            unset($snap);
        }

        $grandTotal = max(0, $subtotal - $discountTotal) + $shippingFee;

        return [
            'cart_id' => (string) $cart->id,
            'branch_id' => (string) $cart->branch_id,
            'currency' => 'VND',
            'fulfillment_type' => $fulfillmentType,
            'subtotal_vnd' => $subtotal,
            'discount_total_vnd' => $discountTotal,
            'tax_total_vnd' => 0,
            'shipping_fee_vnd' => $shippingFee,
            'grand_total_vnd' => $grandTotal,
            'coupon' => $appliedCoupon,
            'lines' => $lineSnapshots,
            'quoted_at' => $now->toIso8601String(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function placeOrder(int $customerId, int $userId, array $data, ?string $idempotencyKey = null): Order
    {
        $scopeKey = "customer:{$customerId}";
        $requestHash = hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));

        if ($idempotencyKey !== null && $idempotencyKey !== '') {
            $existingRecord = $this->orders->findIdempotencyRecord($scopeKey, 'orders.create', $idempotencyKey);
            if ($existingRecord !== null) {
                if ($existingRecord->request_hash !== $requestHash) {
                    abort(409, 'Idempotency-Key đã được sử dụng với dữ liệu đầu vào khác.');
                }
                if ($existingRecord->resource_id !== null) {
                    return $this->orders->findOrderDetailOrFail($existingRecord->resource_id);
                }
            }
        }

        return DB::transaction(function () use ($customerId, $userId, $data, $idempotencyKey, $scopeKey, $requestHash): Order {
            $cart = $this->carts->findCartWithItemsOrFail($data['cart_id'], true);

            if ((int) $cart->customer_id !== $customerId || $cart->status !== 'active') {
                throw ValidationException::withMessages([
                    'cart_id' => ['Giỏ hàng không hợp lệ hoặc đã được đặt hàng.'],
                ]);
            }

            $fulfillmentType = (string) ($data['fulfillment_type'] ?? 'delivery');
            $shippingAddress = null;

            if ($fulfillmentType === 'delivery') {
                if (empty($data['address_id'])) {
                    throw ValidationException::withMessages([
                        'address_id' => ['Đơn giao tận nơi bắt buộc chọn địa chỉ nhận hàng (address_id).'],
                    ]);
                }
                $shippingAddress = $this->customers->findAddressForCustomerOrFail($customerId, $data['address_id']);
            }

            $quote = $this->calculateQuote($customerId, $cart->id, [
                'fulfillment_type' => $fulfillmentType,
                'coupon_code' => $data['coupon_code'] ?? null,
            ]);

            $now = now();
            $reservationMinutes = $this->resolveReservationMinutes();

            /** @var Order $order */
            $order = $this->orders->create([
                'order_number' => 'ORD-' . $now->format('Ymd') . '-' . strtoupper(Str::random(6)),
                'branch_id' => $cart->branch_id,
                'customer_id' => $customerId,
                'created_by' => $userId,
                'channel' => $data['channel'] ?? 'web',
                'fulfillment_type' => $fulfillmentType,
                'status' => 'pending',
                'currency' => 'VND',
                'subtotal' => $quote['subtotal_vnd'],
                'discount_total' => $quote['discount_total_vnd'],
                'tax_total' => 0,
                'shipping_fee' => $quote['shipping_fee_vnd'],
                'grand_total' => $quote['grand_total_vnd'],
                'placed_at' => $now,
                'client_order_id' => $data['client_order_id'] ?? null,
            ]);

            foreach ($quote['lines'] as $line) {
                /** @var ProductVariant $variant */
                $variant = $line['variant'];
                $lineTotal = max(0, (int) $line['raw_subtotal'] - (int) $line['discount_amount']);

                $orderItem = $this->orders->createOrderItem([
                    'order_id' => $order->id,
                    'variant_id' => $variant->id,
                    'sku_snapshot' => $variant->sku,
                    'name_snapshot' => $variant->name,
                    'unit_snapshot' => $variant->unit->name,
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'discount_amount' => $line['discount_amount'],
                    'tax_amount' => 0,
                    'line_total' => $lineTotal,
                ]);

                $this->reserveStockForOrderItem(
                    (int) $cart->branch_id,
                    $orderItem->id,
                    $variant->id,
                    (float) $line['quantity'],
                    $now->copy()->addMinutes($reservationMinutes)
                );
            }

            if ($shippingAddress !== null) {
                $this->orders->createOrderAddress([
                    'order_id' => $order->id,
                    'type' => 'shipping',
                    'recipient_name' => $shippingAddress->recipient_name,
                    'phone' => $shippingAddress->phone,
                    'address_snapshot' => [
                        'line' => $shippingAddress->address_line,
                        'area' => $shippingAddress->administrative_area,
                    ],
                    'latitude' => $shippingAddress->latitude,
                    'longitude' => $shippingAddress->longitude,
                ]);
            }

            /** @var Coupon|null $coupon */
            $coupon = $quote['coupon'];
            if ($coupon !== null && $quote['discount_total_vnd'] > 0) {
                $lockedCoupon = $this->promotions->findActiveCouponByCode($coupon->code, true);
                if ($lockedCoupon === null) {
                    throw ValidationException::withMessages(['coupon_code' => ['Mã ưu đãi đã hết hiệu lực.']]);
                }

                $this->evaluateCouponDiscount($lockedCoupon, $customerId, (int) $cart->branch_id, (int) $quote['subtotal_vnd']);

                $this->promotions->recordRedemption([
                    'coupon_id' => $lockedCoupon->id,
                    'customer_id' => $customerId,
                    'order_id' => $order->id,
                    'status' => 'redeemed',
                    'discount_amount' => $quote['discount_total_vnd'],
                    'redeemed_at' => $now,
                ]);

                $this->orders->createOrderAdjustment([
                    'order_id' => $order->id,
                    'order_item_id' => null,
                    'type' => 'discount',
                    'promotion_id' => $lockedCoupon->promotion_id,
                    'coupon_id' => $lockedCoupon->id,
                    'label_snapshot' => $lockedCoupon->promotion->name,
                    'amount' => $quote['discount_total_vnd'],
                    'calculation_snapshot' => [
                        'coupon_code' => $lockedCoupon->code,
                        'subtotal' => $quote['subtotal_vnd'],
                    ],
                ]);
            }

            $paymentMethod = (string) ($data['payment_method'] ?? 'cod');
            $this->orders->createPayment([
                'order_id' => $order->id,
                'method' => $paymentMethod,
                'provider' => $paymentMethod === 'gateway' ? ($data['payment_provider'] ?? 'sandbox') : null,
                'status' => 'pending',
                'amount' => $order->grand_total,
                'currency' => 'VND',
            ]);

            if ($fulfillmentType === 'delivery') {
                $this->deliveries->create([
                    'order_id' => $order->id,
                    'status' => 'pending',
                    'cod_expected_amount' => $paymentMethod === 'cod' ? $order->grand_total : 0,
                ]);
            }

            $this->orders->recordStatusHistory([
                'order_id' => $order->id,
                'from_status' => null,
                'to_status' => 'pending',
                'changed_by' => $userId,
                'reason' => 'Khách hàng đặt đơn trực tuyến',
                'occurred_at' => $now,
            ]);

            $this->carts->update($cart, ['status' => 'converted']);

            $this->infrastructure->enqueueOutboxEvent([
                'event_type' => 'order.placed',
                'aggregate_type' => 'order',
                'aggregate_id' => (string) $order->id,
                'payload_json' => ['order_id' => $order->id, 'order_number' => $order->order_number],
                'status' => 'pending',
                'attempts' => 0,
                'available_at' => $now,
            ]);

            if ($idempotencyKey !== null && $idempotencyKey !== '') {
                $this->orders->saveIdempotencyRecord([
                    'scope_key' => $scopeKey,
                    'operation' => 'orders.create',
                    'idempotency_key' => $idempotencyKey,
                    'request_hash' => $requestHash,
                    'status' => 'completed',
                    'response_status' => 201,
                    'response_body' => ['order_id' => $order->id, 'order_number' => $order->order_number],
                    'resource_id' => $order->id,
                    'expires_at' => $now->copy()->addDays(30),
                ]);
            }

            return $this->orders->findOrderDetailOrFail($order->id);
        });
    }

    public function paginateMyOrders(int $customerId, int $perPage = 20): LengthAwarePaginator
    {
        return $this->orders->paginateOrders(['customer_id' => $customerId], $perPage);
    }

    public function getMyOrder(int $customerId, int|string $orderId): Order
    {
        $order = $this->orders->findOrderDetailOrFail($orderId);

        if ((int) $order->customer_id !== $customerId) {
            abort(403, 'Bạn không có quyền xem đơn hàng này.');
        }

        return $order;
    }

    public function cancelMyOrder(int $customerId, int $userId, int|string $orderId, ?string $reason): Order
    {
        return DB::transaction(function () use ($customerId, $userId, $orderId, $reason): Order {
            $order = $this->orders->findOrderDetailOrFail($orderId, true);

            if ((int) $order->customer_id !== $customerId) {
                abort(403, 'Bạn không có quyền hủy đơn hàng này.');
            }

            if ($order->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => ['Đơn hàng đã được cửa hàng tiếp nhận xử lý, vui lòng liên hệ hỗ trợ để hủy.'],
                ]);
            }

            $now = now();
            $reservations = $this->inventory->listActiveReservationsForOrder($order->id, true);
            foreach ($reservations as $res) {
                $balance = $this->inventory->findOrFail($res->inventory_balance_id, [], true);
                $balance->fill([
                    'reserved_qty' => number_format(max(0, (float) $balance->reserved_qty - (float) $res->quantity), 3, '.', ''),
                ])->save();

                $res->fill(['status' => 'released', 'released_at' => $now])->save();
            }

            $order->fill([
                'status' => 'cancelled',
                'cancelled_at' => $now,
                'cancel_reason' => $reason ?? 'Khách hàng tự hủy đơn',
            ])->save();

            $this->orders->recordStatusHistory([
                'order_id' => $order->id,
                'from_status' => 'pending',
                'to_status' => 'cancelled',
                'changed_by' => $userId,
                'reason' => $reason ?? 'Khách hàng tự hủy đơn',
                'occurred_at' => $now,
            ]);

            return $this->orders->findOrderDetailOrFail($order->id);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function requestReturn(int $customerId, int $userId, array $data): OrderReturn
    {
        return DB::transaction(function () use ($customerId, $userId, $data): OrderReturn {
            $order = $this->orders->findOrderDetailOrFail($data['order_id'], true);

            if ((int) $order->customer_id !== $customerId) {
                abort(403, 'Bạn không có quyền yêu cầu trả hàng cho đơn này.');
            }

            if ($order->status !== 'completed') {
                throw ValidationException::withMessages([
                    'order_id' => ['Chỉ được yêu cầu trả hàng cho đơn đã hoàn tất (completed).'],
                ]);
            }

            $orderItemsById = $order->items->keyBy('id');

            $orderReturn = $this->orders->createReturn([
                'return_number' => 'RET-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6)),
                'order_id' => $order->id,
                'receiving_branch_id' => $order->branch_id,
                'status' => 'requested',
                'reason' => $data['reason'],
                'requested_by' => $userId,
            ]);

            foreach ($data['items'] as $reqItem) {
                $orderItemId = (int) $reqItem['order_item_id'];
                $orderItem = $orderItemsById->get($orderItemId);

                if ($orderItem === null) {
                    throw ValidationException::withMessages([
                        'items' => ["Dòng đơn #{$orderItemId} không thuộc đơn hàng #{$order->id}."],
                    ]);
                }

                $qty = (float) $reqItem['quantity'];
                // The order lock serializes competing requests for the same line.
                $claimed = \App\Models\ReturnItem::query()
                    ->where('order_item_id', $orderItemId)
                    ->whereHas('orderReturn', fn ($query) => $query->whereNotIn('status', ['rejected', 'cancelled']))
                    ->sum('quantity');
                $remaining = round((float) $orderItem->quantity - (float) $claimed, 3);
                if ($qty <= 0 || $qty > $remaining) {
                    throw ValidationException::withMessages([
                        'items' => ["Số lượng trả vượt quá số lượng đã mua trên dòng #{$orderItemId}."],
                    ]);
                }

                $ratio = (float) $orderItem->quantity > 0 ? ($qty / (float) $orderItem->quantity) : 0;
                $estimatedRefund = (int) round($orderItem->line_total * $ratio);

                $this->orders->createReturnItem([
                    'return_id' => $orderReturn->id,
                    'order_item_id' => $orderItem->id,
                    'quantity' => number_format($qty, 3, '.', ''),
                    'condition' => $reqItem['condition'] ?? 'unopened',
                    'disposition' => 'quarantine',
                    'approved_refund_amount' => $estimatedRefund,
                ]);
            }

            return $orderReturn->load(['order', 'receivingBranch', 'items.orderItem']);
        });
    }

    private function hydrateCartPricing(Cart $cart): Cart
    {
        $subtotal = 0;
        $now = now();

        foreach ($cart->items as $item) {
            $unitPrice = $this->catalog->resolveEffectivePrice((int) $cart->branch_id, $item->variant, $now);
            $lineSubtotal = (int) round(((float) $item->quantity) * $unitPrice);
            $item->setAttribute('unit_price_vnd', $unitPrice);
            $item->setAttribute('line_subtotal_vnd', $lineSubtotal);
            $subtotal += $lineSubtotal;
        }

        $cart->setAttribute('subtotal_vnd', $subtotal);

        return $cart;
    }

    private function evaluateCouponDiscount(Coupon $coupon, int $customerId, int $branchId, int $subtotal): int
    {
        $now = now();
        $promotion = $coupon->promotion;

        if ($promotion->status !== 'active' || $promotion->starts_at->isFuture() || $promotion->ends_at->lte($now)) {
            throw ValidationException::withMessages(['coupon_code' => ['Chương trình khuyến mãi không trong thời gian áp dụng.']]);
        }

        if (($coupon->starts_at !== null && $coupon->starts_at->isFuture()) || ($coupon->ends_at !== null && $coupon->ends_at->lte($now))) {
            throw ValidationException::withMessages(['coupon_code' => ['Mã giảm giá không trong thời gian hiệu lực.']]);
        }

        if ($promotion->branches->isNotEmpty() && ! $promotion->branches->contains('id', $branchId)) {
            throw ValidationException::withMessages(['coupon_code' => ['Mã giảm giá không áp dụng tại chi nhánh đã chọn.']]);
        }

        if ($promotion->min_order_amount !== null && $subtotal < (int) $promotion->min_order_amount) {
            throw ValidationException::withMessages([
                'coupon_code' => ["Đơn hàng chưa đạt giá trị tối thiểu {$promotion->min_order_amount} VND."],
            ]);
        }

        if ($coupon->usage_limit !== null && $this->promotions->countRedeemedOrReserved($coupon->id) >= $coupon->usage_limit) {
            throw ValidationException::withMessages(['coupon_code' => ['Mã giảm giá đã hết lượt sử dụng.']]);
        }

        if ($coupon->usage_limit_per_customer !== null && $this->promotions->countRedeemedOrReserved($coupon->id, $customerId) >= $coupon->usage_limit_per_customer) {
            throw ValidationException::withMessages(['coupon_code' => ['Bạn đã dùng hết số lượt cho phép của mã này.']]);
        }

        $discount = $promotion->discount_type === 'percent'
            ? (int) round($subtotal * ((float) $promotion->discount_value / 100))
            : (int) round((float) $promotion->discount_value);

        if ($promotion->max_discount !== null) {
            $discount = min($discount, (int) $promotion->max_discount);
        }

        return min($subtotal, max(0, $discount));
    }

    private function reserveStockForOrderItem(
        int $branchId,
        int $orderItemId,
        int $variantId,
        float $neededQty,
        \Carbon\CarbonInterface $expiresAt
    ): void {
        $balances = $this->inventory->findSellableBalancesForBranch($branchId, $variantId, true);
        $remaining = $neededQty;

        foreach ($balances as $balance) {
            $available = max(0.0, (float) $balance->on_hand_qty - (float) $balance->reserved_qty);
            if ($available <= 0.0001) {
                continue;
            }

            $take = min($remaining, $available);
            $balance->fill([
                'reserved_qty' => number_format((float) $balance->reserved_qty + $take, 3, '.', ''),
            ])->save();

            $this->inventory->createReservation([
                'order_item_id' => $orderItemId,
                'inventory_balance_id' => $balance->id,
                'lot_id' => null,
                'quantity' => number_format($take, 3, '.', ''),
                'status' => 'active',
                'expires_at' => $expiresAt,
            ]);

            $remaining -= $take;
            if ($remaining <= 0.0001) {
                break;
            }
        }

        if ($remaining > 0.0001) {
            throw ValidationException::withMessages([
                'stock' => ["SKU #{$variantId} không đủ tồn kho khả dụng tại chi nhánh đã chọn."],
            ]);
        }
    }

    private function resolveBranchDeliveryFee(int $branchId): int
    {
        $branchOverride = BranchSetting::query()
            ->where('branch_id', $branchId)
            ->where('key', 'delivery.flat_fee_vnd')
            ->value('value_json');

        if ($branchOverride !== null) {
            return (int) $branchOverride;
        }

        $appDefault = AppSetting::query()
            ->where('key', 'delivery.flat_fee_vnd')
            ->value('value_json');

        return $appDefault !== null ? (int) $appDefault : 5000;
    }

    private function resolveReservationMinutes(): int
    {
        $val = AppSetting::query()
            ->where('key', 'checkout.reservation_minutes')
            ->value('value_json');

        return $val !== null ? max(1, (int) $val) : 15;
    }
}

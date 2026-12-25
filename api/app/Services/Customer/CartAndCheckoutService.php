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
use App\Models\Promotion;
use App\Models\ReturnItem;
use App\Repositories\Contracts\BranchRepositoryInterface;
use App\Repositories\Contracts\CartRepositoryInterface;
use App\Repositories\Contracts\CatalogRepositoryInterface;
use App\Repositories\Contracts\CustomerRepositoryInterface;
use App\Repositories\Contracts\DeliveryRepositoryInterface;
use App\Repositories\Contracts\InfrastructureRepositoryInterface;
use App\Repositories\Contracts\InventoryRepositoryInterface;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Repositories\Contracts\PromotionRepositoryInterface;
use App\Services\PartnerPayments;
use App\Services\SellableStock;
use Carbon\CarbonInterface;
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

    private function checkVersion(Cart $cart, array $options): void
    {
        abort_if(isset($options['version']) && (int) $options['version'] !== (int) $cart->version, 409,
            'Giỏ hàng đã thay đổi. Vui lòng kiểm tra lại trước khi tiếp tục.');
    }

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

    public function setLineQuantity(int $customerId, int|string $cartId, int|string $variantId, float $quantity, array $options = []): Cart
    {
        return DB::transaction(function () use ($customerId, $cartId, $variantId, $quantity, $options): Cart {
            $cart = $this->carts->findCartWithItemsOrFail($cartId, true);

            if ((int) $cart->customer_id !== $customerId || $cart->status !== 'active') {
                throw ValidationException::withMessages([
                    'cart_id' => ['Giỏ hàng không hợp lệ hoặc đã chuyển thành đơn.'],
                ]);
            }

            $this->checkVersion($cart, $options);
            $variant = $this->catalog->findVariantOrFail($variantId);

            if ($quantity <= 0.0001) {
                $this->carts->removeLineItem($cart->id, $variant->id);
            } else {
                if (! $variant->unit->allows_fraction && abs($quantity - round($quantity)) > 0.0001) {
                    throw ValidationException::withMessages([
                        'quantity' => ["Đơn vị '{$variant->unit->name}' không cho phép nhập số lượng lẻ thập phân."],
                    ]);
                }

                $item = $this->carts->upsertLineItem(
                    $cart->id,
                    $variant->id,
                    number_format($quantity, 3, '.', '')
                );
                if (array_key_exists('note', $options)) {
                    $item->note = $options['note'];
                    $item->save();
                }
            }
            $cart->increment('version');

            return $this->hydrateCartPricing($this->carts->findCartWithItemsOrFail($cart->id));
        });
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function calculateQuote(int $customerId, int|string $cartId, array $options = [], bool $lockCoupon = false): array
    {
        $cart = $this->getCartForCustomer($customerId, $cartId);

        $this->checkVersion($cart, $options);
        if ($cart->status !== 'active' || $cart->branch->status !== 'active') {
            throw ValidationException::withMessages(['cart_id' => ['Giỏ hàng hoặc chi nhánh đã ngừng hoạt động.']]);
        }
        $listed = DB::table('branch_products as bp')->join('product_variants as v', 'bp.variant_id', '=', 'v.id')
            ->join('products as p', 'v.product_id', '=', 'p.id')->join('branches as b', 'bp.branch_id', '=', 'b.id')
            ->where('bp.branch_id', $cart->branch_id)->where('bp.is_active', true)->where('b.status', 'active')
            ->where('p.status', 'active')->where('v.status', 'active')->whereIn('bp.variant_id', $cart->items->pluck('variant_id'))
            ->orderBy('bp.variant_id')->lockForUpdate()->pluck('bp.variant_id');
        if ($cart->items->pluck('variant_id')->diff($listed)->isNotEmpty()) {
            throw ValidationException::withMessages(['cart_id' => ['Có sản phẩm đã ngừng bán. Hãy xóa khỏi giỏ hàng.']]);
        }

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
                'note' => $item->note,
                'quantity' => (string) $item->quantity,
                'unit_price' => $unitPrice,
                'raw_subtotal' => $lineRaw,
                'discount_amount' => 0,
            ];
        }

        $fulfillmentType = (string) ($options['fulfillment_type'] ?? 'delivery');
        $address = $fulfillmentType === 'delivery' && ! empty($options['address_id']) ? $this->customers->findAddressForCustomerOrFail($customerId, $options['address_id']) : null;
        app(BranchCheckout::class)->check($cart->branch, $address);
        $shippingFee = $fulfillmentType === 'delivery'
            ? $this->resolveBranchDeliveryFee((int) $cart->branch_id)
            : 0;

        $automatic = Promotion::where('status', 'active')->whereIn('type', ['item_discount', 'shipping_discount'])
            ->whereDoesntHave('coupons')->where('starts_at', '<=', $now)->where('ends_at', '>', $now)
            ->with(['branches', 'variants', 'categories', 'membershipTiers', 'timeWindows'])
            ->orderByDesc('priority')->orderBy('id')->get();
        $offers = [];
        $shippingOffer = null;
        $shippingSaving = 0;
        foreach ($automatic as $promo) {
            try {
                $this->requireScope($promo, $customerId, (int) $cart->branch_id);
            } catch (ValidationException) {
                continue;
            }
            $weights = $this->eligibleLines($promo, $lineSnapshots);
            if (! $weights || array_sum($weights) < $promo->min_order_amount) {
                continue;
            }
            if ($promo->type === 'shipping_discount') {
                $saving = $this->discount($promo, $shippingFee);
                if ($saving > $shippingSaving) {
                    $shippingSaving = $saving;
                    $shippingOffer = $promo;
                }

                continue;
            }
            foreach ($weights as $index => $amount) {
                $saving = $this->discount($promo, $amount);
                if ($saving > $lineSnapshots[$index]['discount_amount']) {
                    $offers[$index] = $promo;
                    $lineSnapshots[$index]['discount_amount'] = $saving;
                }
            }
        }
        $automaticTotal = array_sum(array_column($lineSnapshots, 'discount_amount'));
        $couponAmount = 0;
        $appliedCoupon = null;
        if (! empty($options['coupon_code'])) {
            $coupon = $this->promotions->findActiveCouponByCode((string) $options['coupon_code'], $lockCoupon);
            if (! $coupon) {
                throw ValidationException::withMessages(['coupon_code' => ['Mã giảm giá không tồn tại hoặc đã ngừng hoạt động.']]);
            }
            $promotion = $coupon->promotion;
            $shipping = $promotion->type === 'shipping_discount';
            $exclusive = ! $shipping && $offers && (! $promotion->is_stackable || collect($offers)->contains(fn ($offer) => ! $offer->is_stackable));
            if ($exclusive) {
                foreach (array_keys($offers) as $index) {
                    $lineSnapshots[$index]['discount_amount'] = 0;
                }
                $offers = [];
            }
            $eligible = $this->eligibleLines($promotion, $lineSnapshots);
            $base = array_sum($eligible);
            if (! $base || ($shipping && ! $shippingFee)) {
                throw ValidationException::withMessages(['coupon_code' => ['Giỏ hàng hoặc phương thức nhận hàng không áp dụng mã này.']]);
            }
            $couponAmount = $this->evaluateCouponDiscount($coupon, $customerId, (int) $cart->branch_id, $base, $shipping ? $shippingFee : $base);
            if (($exclusive && $couponAmount <= $automaticTotal) || ($shipping && $couponAmount <= $shippingSaving)) {
                throw ValidationException::withMessages(['coupon_code' => ['Bỏ mã để hưởng ưu đãi tự động có lợi hơn hoặc bằng.']]);
            }
            $appliedCoupon = $coupon;
            if ($shipping) {
                $shippingSaving = $couponAmount;
                $shippingOffer = null;
            }
        }
        $adjustments = [];
        foreach ($offers as $index => $offer) {
            $adjustments[] = [$offer, $lineSnapshots[$index]['discount_amount']];
        }
        if ($shippingOffer) {
            $adjustments[] = [$shippingOffer, $shippingSaving];
        }
        $shippingFee -= $shippingSaving;
        if ($appliedCoupon && ! $shipping) {
            foreach ($this->allocate($couponAmount, $eligible) as $index => $amount) {
                $lineSnapshots[$index]['discount_amount'] += $amount;
            }
        }
        $discountTotal = array_sum(array_column($lineSnapshots, 'discount_amount'));
        $net = $subtotal - $discountTotal;
        $points = (int) ($options['points'] ?? 0);
        $account = DB::table('loyalty_accounts')->where('customer_id', $customerId)->first();
        $limit = min(intdiv($net, 2500), max(0, ($account->points_balance ?? 0) - ($account->reserved_points ?? 0)));
        if ($points > $limit) {
            throw ValidationException::withMessages(['points' => ["Chỉ có thể sử dụng tối đa $limit điểm."]]);
        }
        $weights = array_map(fn ($line) => $line['raw_subtotal'] - $line['discount_amount'], $lineSnapshots);
        foreach ($this->allocate($points, $weights) as $index => $quantity) {
            $lineSnapshots[$index]['points_used'] = $quantity;
        }
        $grandTotal = $subtotal - $discountTotal - $points * 500 + $shippingFee;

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
            'max_points' => $limit,
            'points_vnd' => $points * 500,
            'version' => (int) $cart->version,
            'expires_at' => now()->addMinutes(5)->toIso8601String(),
            'coupon' => $appliedCoupon, 'automatic' => $adjustments, 'coupon_amount' => $couponAmount,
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

        if ($idempotencyKey !== null && mb_strlen($idempotencyKey) > 120) {
            throw ValidationException::withMessages(['idempotency_key' => ['Mã yêu cầu không được vượt quá 120 ký tự.']]);
        }

        return DB::transaction(function () use ($customerId, $userId, $data, $idempotencyKey, $scopeKey, $requestHash): Order {
            if ($idempotencyKey !== null && $idempotencyKey !== '') {
                // Serialize retries for the same customer before the first snapshot read.
                DB::table('customers')->where('id', $customerId)->lockForUpdate()->first(['id']);
            }
            $cart = $this->carts->findCartWithItemsOrFail($data['cart_id'], true);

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

            if (($data['payment_method'] ?? null) === 'gateway' &&
                ! PartnerPayments::accepts((int) $cart->branch_id, $data['payment_provider'] ?? null)) {
                throw ValidationException::withMessages(['payment_provider' => ['Cổng thanh toán chưa khả dụng. Hãy chọn phương thức khác.']]);
            }

            if ((int) $cart->customer_id !== $customerId || $cart->status !== 'active') {
                throw ValidationException::withMessages([
                    'cart_id' => ['Giỏ hàng không hợp lệ hoặc đã được đặt hàng.'],
                ]);
            }

            $this->checkVersion($cart, $data);
            if (isset($data['quote_token'])) {
                MobileQuote::verify($customerId, $data);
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
                'address_id' => $data['address_id'] ?? null,
                'fulfillment_type' => $fulfillmentType,
                'coupon_code' => $data['coupon_code'] ?? null,
                'points' => $data['points'] ?? 0,
            ], true);

            if (isset($data['expected_total_vnd']) && (int) $data['expected_total_vnd'] !== $quote['grand_total_vnd']) {
                throw ValidationException::withMessages([
                    'cart_id' => ['Tổng tiền đã thay đổi. Vui lòng kiểm tra lại báo giá.'],
                ]);
            }

            $now = now();
            $reservationMinutes = $this->resolveReservationMinutes();

            /** @var Order $order */
            $order = $this->orders->create([
                'earn_rate' => $customerId ? app(OrderLoyalty::class)->reserve($customerId, $data['member_user'] ?? $userId, $cart->id, $data) : 0,
                'pos_terminal_id' => $data['terminal'] ?? null, 'cashier_shift_id' => $data['shift'] ?? null,
                'redeemed_points' => $data['points'] ?? 0,
                'order_number' => 'ORD-'.$now->format('Ymd').'-'.strtoupper(Str::random(6)),
                'branch_id' => $cart->branch_id,
                'customer_id' => $customerId ?: null,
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
                $lineTotal = max(0, (int) $line['raw_subtotal'] - (int) $line['discount_amount'] - $line['points_used'] * 500);

                $orderItem = $this->orders->createOrderItem([
                    'order_id' => $order->id,
                    'variant_id' => $variant->id,
                    'note' => $line['note'], 'points_used' => $line['points_used'],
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

            foreach ($quote['automatic'] as [$promo,$saving]) {
                $this->orders->createOrderAdjustment(['order_id' => $order->id, 'order_item_id' => null, 'type' => 'discount', 'promotion_id' => $promo->id,
                    'coupon_id' => null, 'label_snapshot' => $promo->name, 'amount' => $saving, 'calculation_snapshot' => ['type' => $promo->type]]);
            }
            /** @var Coupon|null $coupon */
            $coupon = $quote['coupon'];
            if ($coupon !== null && $quote['coupon_amount'] > 0) {
                $lockedCoupon = $coupon;

                $this->promotions->recordRedemption([
                    'coupon_id' => $lockedCoupon->id,
                    'customer_id' => $customerId,
                    'order_id' => $order->id,
                    'status' => 'redeemed',
                    'discount_amount' => $quote['coupon_amount'],
                    'redeemed_at' => $now,
                ]);

                $this->orders->createOrderAdjustment([
                    'order_id' => $order->id,
                    'order_item_id' => null,
                    'type' => 'discount',
                    'promotion_id' => $lockedCoupon->promotion_id,
                    'coupon_id' => $lockedCoupon->id,
                    'label_snapshot' => $lockedCoupon->promotion->name,
                    'amount' => $quote['coupon_amount'],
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
                'provider' => $paymentMethod === 'gateway' ? $data['payment_provider'] : null,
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
                'reason' => isset($data['terminal']) ? 'Bán tại quầy' : 'Khách hàng đặt đơn trực tuyến',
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
                // Expired records still occupy the unique key. Retire only this scope.
                $expired = DB::table('idempotency_records')->where('scope_key', $scopeKey)
                    ->where('operation', 'orders.create')->where('idempotency_key', $idempotencyKey)
                    ->where('expires_at', '<=', $now)->value('id');
                if ($expired !== null) {
                    DB::table('idempotency_records')->where('id', $expired)->delete();
                }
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

            if ($order->delivery && $order->delivery->status !== 'returned') {
                abort_unless(in_array($order->delivery->status, ['pending', 'assigned'], true), 422, 'Cần xác nhận hàng đã trả về cửa hàng.');
                $order->delivery->update(['status' => 'cancelled']);
            }
            DB::table('coupon_redemptions')->where('order_id', $order->id)->update(['status' => 'released']);
            $now = now();
            $reservations = $this->inventory->listActiveReservationsForOrder($order->id, true);
            foreach ($reservations as $res) {
                $balance = $this->inventory->findOrFail($res->inventory_balance_id, [], true);
                $balance->fill([
                    'reserved_qty' => number_format(max(0, (float) $balance->reserved_qty - (float) $res->quantity), 3, '.', ''),
                ])->save();

                if ($res->lot_id !== null) {
                    $this->inventory->getOrCreateLockedLotBalance($balance->id, (int) $res->lot_id)->decrement('reserved_qty', (float) $res->quantity);
                }
                $res->fill(['status' => 'released', 'released_at' => $now])->save();
            }

            $this->infrastructure->enqueueOutboxEvent(['event_type' => 'order.cancelled', 'aggregate_type' => 'order', 'aggregate_id' => (string) $order->id,
                'payload_json' => ['order_id' => $order->id, 'status' => 'cancelled'], 'status' => 'pending', 'attempts' => 0, 'available_at' => now()]);
            app(OrderLoyalty::class)->finish($order, false);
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
                'proof_path' => $data['proof_path'] ?? null,
                'return_number' => 'RET-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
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
                if (! $orderItem->variant?->unit?->allows_fraction && floor($qty) !== $qty) {
                    throw ValidationException::withMessages(['items' => ['Đơn vị này chỉ nhận trả số lượng nguyên.']]);
                }
                // The order lock serializes competing requests for the same line.
                $claimed = ReturnItem::query()
                    ->where('order_item_id', $orderItemId)
                    ->whereHas('orderReturn', fn ($query) => $query->whereNotIn('status', ['rejected', 'cancelled']))
                    ->sum('quantity');
                $remaining = round((float) $orderItem->quantity - (float) $claimed, 3);
                if ($qty <= 0 || $qty > $remaining) {
                    throw ValidationException::withMessages([
                        'items' => ["Số lượng trả vượt quá số lượng đã mua trên dòng #{$orderItemId}."],
                    ]);
                }

                // Consecutive partial returns must add up to the original line total.
                $estimatedRefund = (int) round($orderItem->line_total * ($claimed + $qty) / $orderItem->quantity)
                    - (int) round($orderItem->line_total * $claimed / $orderItem->quantity);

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

    private function requireScope(Promotion $promotion, int $customerId, int $branchId): void
    {
        $now = now();
        if ($promotion->branches->isNotEmpty() && ! $promotion->branches->contains('id', $branchId)) {
            throw ValidationException::withMessages(['coupon_code' => ['Mã giảm giá không áp dụng tại chi nhánh đã chọn.']]);
        }

        if ($promotion->membershipTiers->isNotEmpty() && ! DB::table('customer_memberships')->where('customer_id', $customerId)
            ->whereIn('membership_tier_id', $promotion->membershipTiers->modelKeys())->exists()) {
            throw ValidationException::withMessages(['coupon_code' => ['Hạng thành viên không phù hợp.']]);
        }
        $local = $now->copy()->setTimezone($promotion->timezone ?: 'Asia/Ho_Chi_Minh');
        if ($promotion->timeWindows->isNotEmpty() && ! $promotion->timeWindows->contains(function ($window) use ($local) {
            $today = $local->isoWeekday();
            $time = $local->format('H:i:s');

            return ($window->weekday === $today && $time >= $window->starts_at_local && ($window->ends_next_day || $time < $window->ends_at_local))
                || ($window->ends_next_day && $window->weekday === ($today === 1 ? 7 : $today - 1) && $time < $window->ends_at_local);
        })) {
            throw ValidationException::withMessages(['coupon_code' => ['Ngoài khung giờ áp dụng mã.']]);
        }

    }

    private function eligibleLines(Promotion $promotion, array $lines): array
    {
        $eligible = [];
        foreach ($lines as $index => $line) {
            $sku = $line['variant'];
            if ($promotion->variants->isNotEmpty() && ! $promotion->variants->contains('id', $sku->id)) {
                continue;
            }
            if ($promotion->categories->isNotEmpty() && $sku->product->categories->intersect($promotion->categories)->isEmpty()) {
                continue;
            }
            $eligible[$index] = $line['raw_subtotal'] - $line['discount_amount'];
        }

        return $eligible;
    }

    private function allocate(int $total, array $weights): array
    {
        $base = array_sum($weights);
        $shares = $remainders = [];
        foreach ($weights as $index => $weight) {
            $product = $weight * $total;
            $shares[$index] = $base ? intdiv($product, $base) : 0;
            $remainders[$index] = $base ? $product % $base : 0;
        }
        arsort($remainders);
        $left = $total - array_sum($shares);
        foreach ($remainders as $index => $_) {
            if ($left-- <= 0) {
                break;
            }
            $shares[$index]++;
        }

        return $shares;
    }

    private function evaluateCouponDiscount(Coupon $coupon, int $customerId, int $branchId, int $subtotal, int $base): int
    {
        $now = now();
        $promotion = $coupon->promotion;

        if ($promotion->status !== 'active' || $promotion->starts_at->isFuture() || $promotion->ends_at->lte($now)) {
            throw ValidationException::withMessages(['coupon_code' => ['Chương trình khuyến mãi không trong thời gian áp dụng.']]);
        }

        if (($coupon->starts_at !== null && $coupon->starts_at->isFuture()) || ($coupon->ends_at !== null && $coupon->ends_at->lte($now))) {
            throw ValidationException::withMessages(['coupon_code' => ['Mã giảm giá không trong thời gian hiệu lực.']]);
        }

        $this->requireScope($promotion, $customerId, $branchId);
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

        return $this->discount($promotion, $base);
    }

    private function discount(Promotion $promotion, int $base): int
    {
        $discount = $promotion->discount_type === 'percent'
            ? (int) floor($base * (float) $promotion->discount_value / 100)
            : (int) round((float) $promotion->discount_value);

        if ($promotion->max_discount !== null) {
            $discount = min($discount, (int) $promotion->max_discount);
        }

        return min($base, max(0, $discount));
    }

    private function reserveStockForOrderItem(
        int $branchId,
        int $orderItemId,
        int $variantId,
        float $neededQty,
        CarbonInterface $expiresAt
    ): void {
        $balances = $this->inventory->findSellableBalancesForBranch($branchId, $variantId, true);
        $remaining = $neededQty;

        foreach (SellableStock::pools($balances, $branchId, $variantId, true) as $pool) {
            $balance = $pool['balance'];
            $lot = $pool['lot'];
            $available = $pool['qty'];
            if ($available <= 0.0001) {
                continue;
            }

            $take = min($remaining, $available);
            $balance->fill([
                'reserved_qty' => number_format((float) $balance->reserved_qty + $take, 3, '.', ''),
            ])->save();

            if ($lot) {
                $lot->increment('reserved_qty', $take);
            }
            $this->inventory->createReservation([
                'order_item_id' => $orderItemId,
                'inventory_balance_id' => $balance->id,
                'lot_id' => $lot?->lot_id,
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

        return self::defaultDeliveryFee();
    }

    public static function defaultDeliveryFee(): int
    {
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

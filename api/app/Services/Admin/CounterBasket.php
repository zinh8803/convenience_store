<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\CashierShift;
use App\Models\Customer;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\PosTerminal;
use App\Models\ProductBarcode;
use App\Models\ProductVariant;
use App\Repositories\Contracts\InventoryRepositoryInterface;
use App\Services\Customer\CartAndCheckoutService;
use App\Services\Customer\OrderLoyalty;
use App\Services\SellableStock;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

final class CounterBasket
{
    public function __construct(private CartAndCheckoutService $checkout, private OrderManagementService $orders, private InventoryRepositoryInterface $inventory) {}

    public function fresh(PosTerminal $m): array
    {
        $cart = Cart::create(['branch_id' => $m->branch_id, 'status' => 'pos', 'expires_at' => now()->addDays(2)]);

        return ['cart' => $cart->id, 'customer' => null, 'points' => 0, 'coupon' => null, 'view' => ['cart' => $cart->id, 'lines' => [], 'total' => 0, 'member' => null]];
    }

    private function quote(Cart $cart, array &$b, ?Customer $customer): void
    {
        $b['stock'] = [];
        $view = ['cart' => $cart->id, 'lines' => [], 'total' => 0, 'member' => $customer ? mb_substr($customer->full_name, 0, 1).'••• · •••'.substr((string) $customer->phone, -3) : null];
        if ($cart->items()->exists()) {
            $q = $this->checkout->calculateQuote((int) $cart->customer_id, $cart->id, ['fulfillment_type' => 'pickup', 'points' => $b['points'], 'coupon_code' => $b['coupon']]);
            foreach ($q['lines'] as $l) {
                $v = $l['variant'];
                $qty = (float) $l['quantity'];
                $stock = SellableStock::pools($this->inventory->findSellableBalancesForBranch($cart->branch_id, $v->id, true), $cart->branch_id, $v->id, true);
                $available = round(collect($stock)->sum('qty'), 3);
                $b['stock'][$v->id] = $available;
                abort_if($available < $qty, 409, 'Không đủ hàng khả dụng cho '.$v->sku);
                $view['lines'][] = ['id' => $v->id, 'sku' => $v->sku, 'name' => $v->name, 'qty' => $qty, 'unit' => $v->unit->name, 'price' => $l['unit_price'], 'discount' => $l['discount_amount'], 'sum' => $l['raw_subtotal'] - $l['discount_amount'] - 500 * $l['points_used']];
            }
            $view = array_replace($view, ['total' => $q['grand_total_vnd'], 'subtotal' => $q['subtotal_vnd'], 'discount' => $q['discount_total_vnd'], 'points' => $b['points'], 'max_points' => $q['max_points'], 'coupon' => $b['coupon']]);
        }
        if ($customer) {
            $rate = app(OrderLoyalty::class)->earnRate($customer->id);
            $view['earn'] = intdiv($view['total'] * $rate, 50000);
        }
        $b['view'] = $view;
    }

    public function apply(CashierShift $s, PosTerminal $m, Request $r, string $action, int $actor): array
    {
        $b = $s->basket;
        $intent = $b['view']['intent'] ?? null;
        if (in_array($action, ['void', 'cancel-intent'], true)) {
            abort_unless(Payment::simulatorEnabled() && $intent && $intent['confirmed'] === ($action === 'void')
                && $r->input('reference') === $intent['reference'], 409, 'Giao dịch không khớp.');
            unset($b['view']['intent']);
            $s->basket = $b;

            return [];
        }
        abort_if(($intent['confirmed'] ?? false) && ! in_array($action, ['otp', 'pay'], true),
            409, 'Giao dịch đã xác nhận. Hãy thu tiền hoặc yêu cầu quản lý hủy mô phỏng.');

        if ($action === 'pay' && $b['points']) {
            $key = 'pos-otp:'.$b['cart'];
            abort_if(RateLimiter::tooManyAttempts($key, 5), 429, 'Quá nhiều lần thử mã. Vui lòng chờ.');
            RateLimiter::hit($key, 180);
        }
        $cart = Cart::where('status', 'pos')->where('branch_id', $m->branch_id)->lockForUpdate()->findOrFail($b['cart']);
        if ($action === 'reset') {
            $cart->update(['status' => 'abandoned']);
            $s->basket = $this->fresh($m);

            return [];
        }
        if ($action === 'member') {
            $raw = $r->validate(['member' => 'nullable|string|max:50'])['member'] ?? '';
            $phone = preg_replace('/^(\+84|84)/', '0', preg_replace('/[\s.-]/', '', $raw));
            $b['customer'] = $raw ? Customer::where('status', 'active')->where(fn ($q) => $q->where('customer_code', $raw)->orWhere('phone', $phone))->whereHas('user', fn ($q) => $q->where('status', 'active'))->firstOrFail()->id : null;
        }
        $customer = $b['customer'] ? Customer::where('status', 'active')->whereHas('user', fn ($q) => $q->where('status', 'active'))->findOrFail($b['customer']) : null;
        // Only expose the POS basket to the shared pricing service inside this transaction.
        $cart->update(['status' => 'active', 'customer_id' => $b['customer']]);
        $result = [];
        if ($action === 'offline') {
            abort_if($b['customer'] || $b['points'] || $b['coupon'] || $intent || $cart->items()->exists(), 409, 'Cần giỏ trống để đồng bộ.');
            $data = $r->validate([
                'lines' => 'required|list|array|min:1|max:20',
                'lines.*.id' => 'required|integer|min:1|distinct',
                'lines.*.qty' => 'required|integer|min:1|max:20',
                'lines.*.price' => 'required|integer|min:1',
                'method' => 'required|in:cash',
                'amount' => 'required|integer|min:1|max:500000',
                'expected_total' => 'required|integer|same:amount',
                'sold_at' => 'required|date|before_or_equal:now',
            ]);
            abort_if(collect($data['lines'])->sum('qty') > 20, 422);
            abort_if(Carbon::parse($data['sold_at'])->lt($s->opened_at), 409, 'Phiếu ngoài ca.');
            foreach ($data['lines'] as $row) {
                $variant = ProductVariant::where('status', 'active')->whereHas('product', fn ($q) => $q->where('status', 'active'))->whereHas('branchProducts', fn ($q) => $q->where('branch_id', $m->branch_id)->where('is_active', true))->findOrFail($row['id']);
                abort_if($variant->unit->allows_fraction, 422);
                CartItem::create(['cart_id' => $cart->id, 'variant_id' => $row['id'], 'quantity' => $row['qty']]);
            }
            $this->quote($cart, $b, null);
            $prices = array_column($data['lines'], 'price', 'id');
            foreach ($b['view']['lines'] as $line) {
                abort_unless((int) $prices[$line['id']] === $line['price'], 409, 'Giá đã thay đổi. Đối chiếu phiếu trước khi tiếp tục.');
            }
            $action = 'pay';
        }
        if (in_array($action, ['scan', 'quantity', 'member', 'discount'], true)) {
            $b['points'] = 0;
            $b['coupon'] = null;
            DB::table('account_challenges')->where('purpose', 'redeem')->where('destination', 'like', $cart->id.':%')->whereNull('consumed_at')->update(['consumed_at' => now()]);
            if ($action === 'scan') {
                $code = $r->validate(['barcode' => 'required|string|max:90'])['barcode'];
                $id = ProductBarcode::where('barcode', $code)->value('variant_id') ?? ProductVariant::where('sku', $code)->value('id');
                abort_unless($id, 422, 'Không nhận diện được mã hàng.');
                $line = CartItem::firstOrNew(['cart_id' => $cart->id, 'variant_id' => $id]);
                $weight = $r->validate(['weight' => 'nullable|numeric|decimal:0,3|min:0.001|max:999'])['weight'] ?? null;
                $unit = ProductVariant::findOrFail($id)->unit;
                $kg = $unit->allows_fraction && strtoupper($unit->code) === 'KG';
                abort_unless($kg === ($weight !== null), 422, 'Nhập khối lượng cho SKU kg, để trống cho hàng đếm.');
                $line->quantity = round((float) $line->quantity + ($weight ?? 1), 3);
                abort_if($line->quantity > 9999, 422);
                $line->save();
            } elseif ($action === 'quantity') {
                $qty = (float) $r->validate(['qty' => 'required|numeric|decimal:0,3|min:0|max:9999'])['qty'];
                abort_if(floor($qty) !== $qty && ! ProductVariant::findOrFail($r->integer('id'))->unit->allows_fraction, 422);
                $line = CartItem::where('cart_id', $cart->id)->where('variant_id', $r->integer('id'))->firstOrFail();
                if ($qty) {
                    $line->update(['quantity' => $qty]);
                } else {
                    $line->delete();
                    if (! $cart->items()->exists()) {
                        $cart->update(['status' => 'abandoned', 'customer_id' => null]);
                        $s->basket = $this->fresh($m);

                        return [];
                    }
                }
            } elseif ($action === 'discount') {
                $r->validate(['coupon' => 'nullable|string|max:60', 'points' => 'required|integer|min:0']);
                $b['points'] = $r->integer('points');
                $b['coupon'] = $r->input('coupon');
                abort_if(! $cart->items()->exists() || (! $customer && ($b['points'] || $b['coupon'])), 422, 'Cần giỏ hàng và thành viên.');
            }
            $this->quote($cart, $b, $customer);
        } elseif ($action === 'otp') {
            abort_unless($customer && $b['points'] > 0, 422);
            $dest = $cart->id.':'.$b['points'];
            $q = DB::table('account_challenges')->where('user_id', $customer->user_id)->where('purpose', 'redeem')->where('destination', $dest);
            abort_if((clone $q)->where('created_at', '>', now()->subSeconds(30))->exists(), 429);
            $q->whereNull('consumed_at')->update(['consumed_at' => now()]);
            $code = (string) random_int(100000, 999999);
            DB::table('account_challenges')->insert(['user_id' => $customer->user_id, 'purpose' => 'redeem', 'destination' => $dest, 'secret_hash' => password_hash($code, PASSWORD_DEFAULT), 'expires_at' => now()->addMinutes(3), 'attempt_count' => 0, 'created_at' => now(), 'updated_at' => now()]);
            Notification::create(['user_id' => $customer->user_id, 'type' => 'pos_verification', 'title' => "Quầy {$m->code} · Dùng {$b['points']} điểm · Mã $code có hiệu lực 3 phút", 'data' => ['cart_id' => $cart->id]]);
        } elseif ($action === 'intent') {
            abort_unless(Payment::simulatorEnabled() && $b['view']['total'] > 0, 403);
            $method = $r->validate(['method' => 'required|in:qr,card'])['method'];
            $b['view']['intent'] = ['method' => $method, 'reference' => 'TEST-'.Str::upper(Str::random(14)), 'amount' => $b['view']['total'], 'currency' => 'VND', 'until' => now()->addMinutes(3)->timestamp, 'confirmed' => false];
        } elseif ($action === 'confirm') {
            $intent = $b['view']['intent'] ?? null;
            abort_unless(Payment::simulatorEnabled() && $intent && ! $intent['confirmed'] && $intent['until'] > now()->timestamp && $r->input('reference') === $intent['reference'] && $r->integer('amount') === $intent['amount'] && $r->input('currency') === 'VND', 409, 'Giao dịch không khớp.');
            $b['view']['intent']['confirmed'] = true;
        } elseif ($action === 'pay') {
            abort_unless($b['view']['lines'], 422);
            $result = $this->pay($s, $m, $cart, $b, $customer, $r, $actor);
            $fresh = $this->fresh($m);
            $fresh['view']['paid'] = ['amount' => $result['receipt']['total'], 'change' => $result['receipt']['change']];
            $s->basket = $fresh;

            return $result;
        } else {
            abort(422);
        }
        $cart->update(['status' => 'pos', 'customer_id' => null]);
        $s->basket = $b;

        return $result;
    }

    private function pay($s, $m, $cart, $b, $customer, Request $r, int $actor): array
    {
        $r->validate(['amount' => 'required|integer|min:0|max:99999999999', 'method' => 'required|in:cash,card,qr', 'otp' => 'nullable|string|digits:6']);
        $view = $b['view'];
        $method = $r->input('method');
        $cash = $method === 'cash';
        $amount = $r->integer('amount');
        $total = $view['total'];
        abort_if(($r->has('expected_total') && $r->integer('expected_total') !== $total) ||
            ($r->has('cart_id') && $r->integer('cart_id') !== $cart->id), 409, 'Cần đồng bộ lại giỏ và giá.');

        $intent = $view['intent'] ?? null;
        if ($cash) {
            abort_if($amount < $total || $intent, 422, 'Tiền nhận chưa đủ hoặc còn giao dịch điện tử.');
        } else {
            abort_unless(Payment::simulatorEnabled() && $intent && $intent['method'] === $method && $intent['confirmed'] && $intent['until'] > now()->timestamp && $amount === $total, 409, 'Chưa xác nhận thanh toán hoặc đã quá hạn.');
        }
        $check = $b;
        $this->quote($cart, $check, $customer);
        // MySQL JSON normalizes object key order. Compare line values by key.
        abort_unless($check['view']['lines'] == $view['lines'] && $check['view']['total'] === $total, 409, 'Giá đã thay đổi. Hãy tính lại giỏ.');
        $order = $this->checkout->placeOrder((int) $cart->customer_id, $actor, ['client_order_id' => $r->input('key'), 'member_user' => $customer?->user_id, 'cart_id' => $cart->id, 'channel' => 'pos', 'terminal' => $m->id, 'shift' => $s->id, 'fulfillment_type' => 'pickup', 'points' => $b['points'], 'coupon_code' => $b['coupon'], 'otp' => $r->input('otp'), 'payment_method' => $method, 'expected_total_vnd' => $total]);
        $payment = $order->payments()->firstOrFail();
        $payment->update(['cashier_shift_id' => $s->id, 'status' => 'succeeded', 'paid_at' => now(), 'received_by' => $actor, 'provider' => $cash ? null : 'local_simulator', 'provider_transaction_id' => $intent['reference'] ?? null]);
        foreach (['confirmed', 'preparing'] as $status) {
            $this->orders->transitionOrderStatus($order->id, $status, null, $actor);
        }
        $order->forceFill(['packed_at' => now(), 'packed_by' => $actor])->save();
        $order = $this->orders->transitionOrderStatus($order->id, 'completed', null, $actor);
        foreach ($view['lines'] as &$line) {
            $line['item'] = $order->items->firstWhere('variant_id', $line['id'])->id;
        }
        unset($line,$view['member'],$view['max_points'],$view['intent']);
        $receipt = $view + ['number' => $order->order_number, 'terminal' => $m->code, 'branch' => $m->branch->code, 'time' => now()->toIso8601String(), 'method' => $method, 'reference' => $intent['reference'] ?? null, 'tendered' => $amount, 'change' => $amount - $total];
        if ($r->route('action') === 'offline') {
            $receipt['offline_at'] = $r->input('sold_at');
            $receipt['offline_key'] = $r->input('key');
        }
        DB::table('pos_receipts')->insert(['order_id' => $order->id, 'cashier_shift_id' => $s->id, 'snapshot' => json_encode($receipt, JSON_THROW_ON_ERROR), 'reference' => $receipt['reference'], 'created_at' => now()]);

        return ['receipt' => $receipt] + ($cash ? ['payment' => $payment->id, 'amount' => $total] : []);
    }
}

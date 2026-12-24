<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ApiController;
use App\Models\BranchUser;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Admin\OrderManagementService;
use App\Services\PartnerPayments;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class WebOperationsController extends ApiController
{
    public function challenge(Request $request): JsonResponse
    {
        abort_unless(app()->environment('local', 'testing'), 503, 'Chưa cấu hình nhà cung cấp OTP.');
        $data = $request->validate(['cart_id' => 'required|integer', 'points' => 'required|integer|min:1']);
        $user = $this->requireUser($request);
        $cart = DB::table('carts')->where('customer_id', $user->customer->id)->where('status', 'active')->where('id', $data['cart_id'])->firstOrFail();
        $code = (string) random_int(100000, 999999);
        DB::table('account_challenges')->where('user_id', $user->id)->where('purpose', 'redeem')->whereNull('consumed_at')->update(['consumed_at' => now()]);
        DB::table('account_challenges')->insert(['user_id' => $user->id, 'purpose' => 'redeem', 'destination' => $cart->id.':'.$data['points'],
            'secret_hash' => password_hash($code, PASSWORD_DEFAULT), 'expires_at' => now()->addMinutes(3), 'attempt_count' => 0, 'created_at' => now(), 'updated_at' => now()]);

        return $this->ok(['local_code' => $code])->header('Cache-Control', 'no-store');
    }

    public function loyalty(Request $request): JsonResponse
    {
        $customer = $this->requireUser($request)->customer;

        return $this->ok(DB::table('loyalty_entries as e')->join('loyalty_accounts as a', 'a.id', '=', 'e.loyalty_account_id')
            ->where('a.customer_id', $customer->id)->latest('e.id')->limit(100)->get(['e.id', 'e.type', 'e.order_id', 'e.points_delta', 'e.occurred_at']));
    }

    public function report(Request $request): JsonResponse
    {
        $request->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d']);
        $start = $request->filled('from') ? Carbon::parse($request->input('from'), 'Asia/Ho_Chi_Minh')->setTimezone(config('app.timezone')) : null;
        $end = $request->filled('to') ? Carbon::parse($request->input('to'), 'Asia/Ho_Chi_Minh')->addDay()->setTimezone(config('app.timezone')) : null;
        abort_if($start && $end && $end <= $start, 422, 'Khoảng ngày không hợp lệ.');
        $orders = DB::table('orders as o')->when($request->attributes->get('allowed_branches'), fn ($q, $ids) => $q->whereIn('o.branch_id', $ids))
            ->when($start, fn ($q) => $q->where('o.placed_at', '>=', $start))->when($end, fn ($q) => $q->where('o.placed_at', '<', $end));
        $sales = (clone $orders)->where('o.status', 'completed')->selectRaw('o.branch_id, count(*) as orders_count, sum(o.grand_total) as gross,sum(o.redeemed_points) as points_used,sum(o.discount_total) as discounts')->groupBy('o.branch_id');
        $paid = (clone $orders)->join('payments as p', 'p.order_id', '=', 'o.id')->where('p.status', 'succeeded')->selectRaw('o.branch_id,sum(p.amount) as collected')->groupBy('o.branch_id');
        $refunds = (clone $orders)->join('payments as p', 'o.id', '=', 'p.order_id')->join('refunds as r', 'p.id', '=', 'r.payment_id')
            ->where('r.status', 'succeeded')->selectRaw("o.branch_id,sum(case when o.status='completed' then r.amount else 0 end) as refunded_total,sum(r.amount) as all_refunds")->groupBy('o.branch_id');
        $cod = (clone $orders)->join('deliveries as d', 'o.id', '=', 'd.order_id')->join('cod_collections as c', 'c.delivery_id', '=', 'd.id')
            ->where('c.status', 'collected')->selectRaw('o.branch_id,sum(c.amount) as outstanding')->groupBy('o.branch_id');
        $codes = (clone $orders)->join('coupon_redemptions as cr', 'o.id', '=', 'cr.order_id')->where('o.status', 'completed')->where('cr.status', '!=', 'released')->selectRaw('o.branch_id,count(*) as codes_used')->groupBy('o.branch_id');

        return $this->ok(DB::table('branches as b')
            ->when($request->attributes->get('allowed_branches'), fn ($q, $ids) => $q->whereIn('b.id', $ids))->leftJoinSub($sales, 's', 's.branch_id', '=', 'b.id')
            ->leftJoinSub($paid, 'paid', 'paid.branch_id', '=', 'b.id')->leftJoinSub($codes, 'codes', 'codes.branch_id', '=', 'b.id')->leftJoinSub($refunds, 'r', 'r.branch_id', '=', 'b.id')->leftJoinSub($cod, 'c', 'c.branch_id', '=', 'b.id')
            ->get(['b.id', 'b.name', 'orders_count', 'gross', 'refunded_total', 'outstanding', 'collected', 'all_refunds', 'points_used', 'discounts', 'codes_used'])
            ->map(function ($row) {
                // MySQL returns SUM as decimal strings even for whole VND.
                foreach (['orders_count', 'gross', 'refunded_total', 'outstanding', 'collected', 'all_refunds', 'points_used', 'discounts', 'codes_used'] as $field) {
                    $row->$field = (int) $row->$field;
                }

                return $row;
            }));
    }

    public function alerts(Request $request): JsonResponse
    {
        return $this->ok(DB::table('inventory_lots as l')->join('product_variants as v', 'v.id', '=', 'l.variant_id')
            ->join('inventory_lot_balances as lb', 'lb.lot_id', '=', 'l.id')
            ->join('inventory_balances as ib', 'ib.id', '=', 'lb.inventory_balance_id')
            ->join('stock_locations as sl', 'sl.id', '=', 'ib.stock_location_id')
            ->where('lb.on_hand_qty', '>', 0)->distinct()
            ->when($request->attributes->get('allowed_branches'), fn ($q, $ids) => $q->whereIn('sl.branch_id', $ids))
            ->whereDate('l.expires_at', '<=', now()->addDays(7))->orderBy('l.expires_at')->get(['l.id', 'sl.branch_id', 'l.lot_code as code', 'v.name', 'l.expires_at', 'l.status']));
    }

    public function payments(Request $request): JsonResponse
    {
        $totals = DB::table('refunds')->groupBy('payment_id')->selectRaw("payment_id,
            sum(case when status = 'succeeded' then amount else 0 end) as refunded,
            sum(case when status = 'pending' then amount else 0 end) as processing");

        return $this->ok(DB::table('payments as p')->join('orders as o', 'o.id', '=', 'p.order_id')
            ->leftJoinSub($totals, 'r', 'r.payment_id', '=', 'p.id')
            ->when($request->attributes->get('allowed_branches'), fn ($q, $ids) => $q->whereIn('o.branch_id', $ids))->latest('p.id')
            ->get(['p.id', 'p.order_id', 'o.branch_id', 'p.method', 'p.amount', 'p.provider', 'p.status', 'p.provider_transaction_id', 'p.paid_at', 'o.order_number', 'o.fulfillment_type', 'o.status as order_status', 'r.refunded', 'r.processing'])
            ->map(function ($payment) {
                $payment->refunded = (int) $payment->refunded;
                $payment->processing = (int) $payment->processing;
                $payment->refund_due = $payment->order_status === 'cancelled' && $payment->status === 'succeeded'
                    ? max(0, $payment->amount - $payment->refunded - $payment->processing) : 0;

                return $payment;
            }));
    }

    public function payment(Request $request, string $id): JsonResponse
    {
        $data = $request->validate(['amount' => 'required|integer|min:0', 'reference' => 'required|string|max:80', 'result' => 'required|in:success,failed']);
        $payment = Payment::findOrFail($id);

        return DB::transaction(function () use ($data, $payment, $request) {
            $order = Order::lockForUpdate()->findOrFail($payment->order_id);
            $p = Payment::lockForUpdate()->findOrFail($payment->id);
            $simulated = $p->method === 'gateway';
            abort_if($simulated && (! Payment::simulatorEnabled() || ! in_array($p->provider, ['local_simulator', ...PartnerPayments::CHANNELS], true)), 403);
            abort_if($p->method === 'cod' && $order->fulfillment_type === 'delivery', 422, 'Thu tiền khi xác nhận giao hàng.');
            $provider = $simulated ? $p->provider : 'manual';
            $prior = DB::table('payment_events')->where('provider', $provider)->where('provider_event_id', $data['reference'])->first();
            if ($prior) {
                abort_if((int) $prior->payment_id !== $p->id || (int) json_decode($prior->payload_redacted)->amount !== (int) $data['amount'] || $prior->event_type !== $data['result'], 409);

                return $this->ok(['id' => $p->id, 'result' => $prior->processing_status]);
            }
            abort_if($p->status === 'succeeded', 409, 'Đã ghi nhận thanh toán.');
            if ($data['result'] === 'success' && $order->status === 'pending' && $p->method !== 'cod' &&
                DB::table('stock_reservations as r')->join('order_items as i', 'i.id', '=', 'r.order_item_id')
                    ->where('i.order_id', $order->id)->where('r.status', 'active')->where('r.expires_at', '<=', now())->exists()) {
                app(OrderManagementService::class)->transitionOrderStatus($order->id, 'cancelled', 'Thanh toán đến sau hạn giữ hàng', $this->requireUserId($request));
                $order->refresh();
            }
            $state = match (true) {
                $data['result'] === 'failed' => 'failed',
                (int) $data['amount'] !== $p->amount => 'mismatch',
                $order->status === 'cancelled' => 'refund_required',
                default => 'processed',
            };
            DB::table('payment_events')->insert(['payment_id' => $p->id, 'provider' => $provider, 'merchant_account_ref' => 'web',
                'provider_event_id' => $data['reference'], 'event_type' => $data['result'], 'verification_status' => $simulated ? 'simulated' : 'manual',
                'processing_status' => $state, 'payload_redacted' => json_encode(['amount' => (int) $data['amount']]), 'received_at' => now(), 'processed_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
            if (in_array($provider, PartnerPayments::CHANNELS, true) && in_array($state, ['mismatch', 'refund_required'], true)) {
                PartnerPayments::record($order->branch_id, $provider, 'event', $data['reference'], (int) $data['amount'], $p->amount, $this->requireUserId($request), $state);
            }
            if (in_array($state, ['processed', 'refund_required'], true)) {
                $p->update(['status' => 'succeeded', 'provider_transaction_id' => $data['reference'], 'received_by' => $this->requireUserId($request), 'paid_at' => now()]);
            }

            return $this->ok(['id' => $p->id, 'result' => $state]);
        });
    }

    public function events(Request $request): JsonResponse
    {
        return $this->ok(DB::table('payment_events as e')->leftJoin('payments as p', 'p.id', '=', 'e.payment_id')->leftJoin('orders as o', 'o.id', '=', 'p.order_id')
            ->when($request->attributes->get('allowed_branches'), fn ($q, $ids) => $q->whereIn('o.branch_id', $ids))->latest('e.id')->limit(200)->get(['e.id', 'o.branch_id', 'e.payment_id', 'e.provider_event_id as name', 'e.processing_status as status', 'e.received_at']));
    }

    public function delivery(Request $request, string $id, OrderManagementService $orders): JsonResponse
    {
        $data = $request->validate(['event' => 'required|in:picked_up,delivered,failed,returned', 'note' => 'nullable|string|max:255|required_if:event,failed',
            'proof' => 'required_if:event,delivered|image|mimes:png,jpeg,webp|max:5120', 'amount' => 'nullable|integer|min:0']);
        $user = $this->requireUserId($request);
        $orderId = Delivery::findOrFail($id)->order_id;
        $proof = null;
        try {
            return DB::transaction(function () use ($id, $data, $user, $orderId, $orders, $request, &$proof) {
                $order = Order::lockForUpdate()->findOrFail($orderId);
                $delivery = Delivery::lockForUpdate()->findOrFail($id);
                abort_if($delivery->shipper_shift_id, 409, 'Chuyến đang xử lý trên ứng dụng.');
                $assignment = $delivery->assignments()->whereNull('ended_at')->firstOrFail();
                $staff = BranchUser::whereKey($assignment->branch_user_id)->where('branch_id', $order->branch_id)
                    ->onDuty()->whereHas('roles', fn ($q) => $q->where('roles.code', 'shipper'))->first();
                abort_unless($staff && (int) $staff->user_id === $user, 403, 'Chỉ nhân viên được phân công có thể cập nhật chuyến.');
                abort_unless(in_array($order->status, ['confirmed', 'preparing'], true), 409);
                $event = $data['event'];
                $allowed = ['assigned' => ['picked_up'], 'picked_up' => ['delivered', 'failed'], 'failed' => ['returned', 'picked_up']];
                abort_unless(in_array($event, $allowed[$delivery->status] ?? [], true), 409, 'Trạng thái giao hàng đã thay đổi.');
                $payment = $order->payments()->lockForUpdate()->firstOrFail();
                abort_if($payment->method !== 'cod' && $payment->status !== 'succeeded', 422, 'Chưa thanh toán.');
                if ($event === 'delivered') {
                    abort_if((int) ($data['amount'] ?? 0) !== (int) $delivery->cod_expected_amount, 422, 'Tiền thu không khớp COD.');
                    $proof = $request->file('proof')->store('delivery-proof', 'local');
                    abort_unless($proof, 500);
                    if ($payment->method === 'cod') {
                        $payment->update(['status' => 'succeeded', 'paid_at' => now(), 'received_by' => $user]);
                        $delivery->codCollections()->create(['payment_id' => $payment->id, 'collector_branch_user_id' => $staff->id,
                            'amount' => $payment->amount, 'collected_at' => now(), 'status' => 'collected']);
                    }
                    $delivery->delivered_at = now();
                } elseif ($event === 'failed') {
                    $delivery->failed_at = now();
                    $delivery->failure_reason = $data['note'];
                } elseif ($event === 'picked_up') {
                    $delivery->picked_up_at = now();
                }
                $delivery->version++;
                $delivery->status = $event;
                $delivery->save();
                $delivery->events()->create(['assignment_id' => $assignment->id, 'event_type' => $event, 'actor_id' => $user,
                    'occurred_at' => now(), 'note' => $data['note'] ?? null, 'proof_path' => $proof, 'operation_key' => (string) Str::uuid()]);
                if (in_array($event, ['delivered', 'returned'], true)) {
                    $orders->transitionOrderStatus($order->id, $event === 'delivered' ? 'completed' : 'cancelled', $data['note'] ?? null, $user);
                }

                return $this->ok(['id' => $delivery->id]);
            });
        } catch (\Throwable $error) {
            if ($proof) {
                Storage::disk('local')->delete($proof);
            }
            throw $error;
        }
    }

    public function reject(Request $request, string $id): JsonResponse
    {
        $reason = $request->validate(['reason' => 'required|string|max:200'])['reason'];

        return DB::transaction(function () use ($request, $id, $reason) {
            $changed = DB::table('returns')->where('id', $id)->where('status', 'requested')->where('requested_by', '<>', $this->requireUserId($request))
                ->update(['status' => 'rejected', 'approved_by' => $this->requireUserId($request), 'updated_at' => now()]);
            abort_unless($changed, 409);
            DB::table('audit_logs')->insert(['action' => 'return.rejected', 'actor_id' => $this->requireUserId($request), 'entity_type' => 'return', 'entity_id' => $id,
                'after_json' => json_encode(['reason' => $reason]), 'occurred_at' => now(), 'created_at' => now()]);

            return $this->ok(['id' => $id]);
        });
    }
}

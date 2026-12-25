<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\CashierShift;
use App\Models\CashMovement;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\Payment;
use App\Models\PosTerminal;
use App\Models\ProductVariant;
use App\Models\ReceiptPrintLog;
use App\Repositories\Contracts\CatalogRepositoryInterface;
use App\Services\Admin\CounterBasket;
use App\Services\Admin\OrderManagementService;
use App\Services\Admin\PosManagementService;
use App\Services\Customer\CartAndCheckoutService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

final class CounterController extends ApiController
{
    public function __construct(private CounterBasket $sales, private PosManagementService $pos, private OrderManagementService $orders) {}

    private function access(Request $r): array
    {
        $id = $r->validate(['branch_id' => 'required|integer|min:1'])['branch_id'];
        $u = $r->user();
        $staff = $u->branchUsers()->onDuty()->where('branch_id', $id)->first();
        $admin = $u->globalRoles()->where('scope_type', 'global')->where('roles.code', 'chain_admin')->exists();
        $can = fn ($key) => $admin || ($staff && $staff->roles()->where('scope_type', 'branch')->whereHas('permissions', fn ($q) => $q->where('permissions.code', 'admin.'.$key))->exists());
        $sell = $can('payments.record');
        $manage = $sell && $can('cod_settlements.store') && $can('refunds.store');
        abort_unless($sell, 403);

        return [Branch::where('status', 'active')->findOrFail($id), $staff, $manage];
    }

    public function index(Request $r)
    {
        [$branch,$staff,$manage] = $this->access($r);
        $list = PosTerminal::where('branch_id', $branch->id)->where('status', 'active')->get(['id', 'code', 'name']);
        $machine = $list->firstWhere('id', $r->integer('terminal_id'));
        $shift = $machine ? CashierShift::where('pos_terminal_id', $machine->id)->latest('id')->first() : null;
        $own = $shift && $staff && $shift->cashier_branch_user_id == $staff->id;
        $view = ['terminals' => $list, 'manage' => $manage, 'own' => (bool) $own, 'simulator' => Payment::simulatorEnabled(), 'staff' => (bool) $staff];
        if ($shift && $shift->basket !== null && ($manage || $own)) {
            $view['shift'] = $this->summary($shift);
            $view['moves'] = $shift->cashMovements()->latest('id')->get(['type', 'amount_signed', 'reason', 'created_at']);
            $view['cod'] = DB::table('cod_settlements')->where('branch_id', $branch->id)->where('received_amount', '>', 0)->whereNotIn('id', DB::table('cash_movements')->whereNotNull('cod_settlement_id')->select('cod_settlement_id'))->latest('id')->limit(50)->get(['id', 'received_amount']);
            $view['returns'] = OrderReturn::where('receiving_branch_id', $branch->id)->whereHas('order', fn ($q) => $q->where('channel', 'pos')->where('branch_id', $branch->id))->whereIn('status', ['requested', 'completed'])->whereDoesntHave('refunds')->with('items')->get()->map(fn ($x) => ['id' => $x->id, 'number' => $x->return_number, 'amount' => $x->items->sum('approved_refund_amount'), 'reason' => $x->reason]);
        } elseif ($shift && $shift->status !== 'closed') {
            $view['busy'] = true;
        }
        if ($machine) {
            $q = DB::table('pos_receipts as p')->join('orders as o', 'o.id', '=', 'p.order_id')->where('o.branch_id', $branch->id);
            if ($r->filled('receipt')) {
                $q->where('o.order_number', $r->string('receipt')->toString());
            } else {
                $q->where('o.pos_terminal_id', $machine->id);
            }
            $view['receipts'] = $q->latest('o.id')->limit(15)->pluck('p.snapshot')->map(fn ($x) => json_decode($x));
            $view['history'] = CashierShift::where('pos_terminal_id', $machine->id)->where('status', 'closed')->latest('id')->limit(12)->get(['id', 'actual_closing_cash', 'difference_amount', 'expected_closing_cash', 'variance_reason', 'approval_note', 'approved_by', 'closed_at']);
        }

        return $this->ok($view);
    }

    public function catalog(Request $r, CatalogRepositoryInterface $catalog)
    {
        [$branch,$staff] = $this->access($r);
        abort_unless($staff, 403);
        $variants = ProductVariant::where('status', 'active')->whereHas('branchProducts', fn ($q) => $q->where('branch_id', $branch->id)->where('is_active', true))
            ->whereHas('product', fn ($q) => $q->where('status', 'active'))->whereHas('unit', fn ($q) => $q->where('allows_fraction', false))->with('barcodes')->get();

        return $this->ok($variants->map(fn ($v) => ['id' => $v->id, 'name' => $v->name, 'sku' => $v->sku, 'codes' => $v->barcodes->pluck('barcode'), 'price' => $catalog->resolveEffectivePrice($branch->id, $v), 'available' => (int) $catalog->calculateSellableAvailableQty($branch->id, $v->id)])->filter(fn ($v) => $v['available'] > 0 && $v['price'] > 0)->values());
    }

    private function summary(CashierShift $s): array
    {
        return ['id' => $s->id, 'version' => $s->version, 'state' => $s->status, 'opening' => $s->opening_cash, 'expected' => $s->opening_cash + (int) $s->cashMovements()->sum('amount_signed'), 'counted' => $s->actual_closing_cash, 'variance' => $s->difference_amount, 'reason' => $s->variance_reason, 'basket' => $s->basket['view'] + ['stock' => $s->basket['stock'] ?? null], 'paired' => (bool) $s->display_hash];
    }

    public function pair(Request $r)
    {
        $code = $r->validate(['code' => 'required|string|digits:8'])['code'];

        return DB::transaction(function () use ($code) {
            $s = CashierShift::where('pair_hash', hash('sha256', $code))->where('pair_until', '>', now())->where('status', 'open')->lockForUpdate()->first();
            abort_unless($s, 403, 'Mã ghép không hợp lệ hoặc hết hạn.');
            $token = Str::random(64);
            $s->pair_hash = null;
            $s->display_hash = hash('sha256', $token);
            $s->save();

            return $this->ok(['token' => $token])->header('Cache-Control', 'no-store');
        });
    }

    public function display(Request $r)
    {
        $s = CashierShift::where('display_hash', hash('sha256', (string) $r->bearerToken()))->where('status', 'open')->first();
        abort_unless($s, 403);

        return $this->ok(['terminal' => $s->posTerminal->code, 'version' => $s->version, 'shift' => $s->id, 'basket' => $s->basket['view']])->header('Cache-Control', 'no-store');
    }

    public function change(Request $r, string $action)
    {
        [$branch,$staff,$manage] = $this->access($r);
        $actor = $r->user()->id;
        // Several checkouts can share a single public address.
        $bucket = 'pos-counter:'.$actor;
        abort_if(RateLimiter::tooManyAttempts($bucket, 180), 429);
        RateLimiter::hit($bucket, 60);
        if ($action === 'register') {
            abort_unless($manage, 403);
            $data = $r->validate(['code' => 'required|alpha_dash:ascii|max:32', 'name' => 'required|string|max:100']);

            return DB::transaction(function () use ($branch, $data) {
                Branch::lockForUpdate()->findOrFail($branch->id);
                abort_if(PosTerminal::where('branch_id', $branch->id)->where('code', strtoupper($data['code']))->exists(), 409, 'Mã máy đã tồn tại.');

                return $this->ok(['id' => $this->pos->registerTerminal(['branch_id' => $branch->id] + $data)->id]);
            });
        }
        $r->validate(['terminal_id' => 'required|integer', 'key' => 'required|uuid']);

        return DB::transaction(function () use ($r, $action, $branch, $staff, $manage, $actor) {
            $m = PosTerminal::where('branch_id', $branch->id)->where('status', 'active')->lockForUpdate()->find($r->integer('terminal_id'));
            abort_unless($m, 403);
            $key = $r->input('key');
            $hash = hash_hmac('sha256', json_encode([$actor, $action, in_array($action, ['offline', 'offline-void'], true) ? $r->except('version') : $r->all()], JSON_THROW_ON_ERROR), config('app.key'));
            $old = DB::table('pos_operations')->where('operation_key', $key)->first();
            if ($old) {
                abort_unless(hash_equals($old->fingerprint, $hash), 409);

                $out = ['replayed' => true];
                if (in_array($action, ['pay', 'offline'], true)) {
                    $snapshot = DB::table('pos_receipts as p')->join('orders as o', 'o.id', '=', 'p.order_id')
                        ->where('o.pos_terminal_id', $m->id)->where('o.client_order_id', $key)->value('p.snapshot');
                    if ($snapshot) {
                        $out['receipt'] = json_decode($snapshot, true);
                    }
                }

                return $this->ok($out);
            }
            $result = [];
            if ($action === 'open') {
                abort_unless($staff, 403, 'Cần phân công nhân viên tại chi nhánh.');
                $opening = $r->validate(['amount' => 'required|integer|min:0|max:9999999999'])['amount'];
                $s = $this->pos->openShift(['pos_terminal_id' => $m->id, 'cashier_branch_user_id' => $staff->id, 'opening_cash' => $opening], $actor);
                $s->version = 1;
                $s->basket = $this->sales->fresh($m);
            } else {
                $r->validate(['shift_id' => 'required|integer', 'version' => 'required|integer']);
                $s = CashierShift::where('pos_terminal_id', $m->id)->lockForUpdate()->findOrFail($r->integer('shift_id'));
                $own = $staff && $staff->id == $s->cashier_branch_user_id;
                $approval = in_array($action, ['approve', 'refund', 'confirm', 'void'], true);
                abort_unless($approval ? $manage : ($own || ($manage && in_array($action, ['close', 'reset'], true))), 403);
                abort_unless($s->basket !== null && $s->version === $r->integer('version') && $s->status === ($action === 'approve' ? 'reconciling' : 'open'), 409, 'Ca hoặc giỏ đã thay đổi. Hãy đồng bộ.');
                switch ($action) {
                    case 'offline-void':
                        $r->validate(['reason' => 'required|string|max:150', 'amount' => 'required|integer|min:1|max:500000']);
                        $this->movement($s, $actor, 'cash_out', 0, $key, ['reason' => 'Hủy phiếu '.$key.' ('.$r->integer('amount').') '.$r->reason]);
                        break;
                    case 'pairing':
                        $result['code'] = (string) random_int(10000000, 99999999);
                        $s->pair_hash = hash('sha256', $result['code']);
                        $s->pair_until = now()->addMinutes(2);
                        $s->display_hash = null;
                        break;
                    case 'movement':
                        $data = $r->validate(['amount' => 'required|integer|min:1|max:9999999999', 'type' => 'required|in:cash_in,cash_out', 'reason' => 'required|string|max:190']);
                        $this->movement($s, $actor, $data['type'], ($data['type'] === 'cash_in' ? 1 : -1) * (int) $data['amount'], $key, ['reason' => $data['reason']]);
                        break;
                    case 'cod':
                        $cod = DB::table('cod_settlements')->where('branch_id', $m->branch_id)->lockForUpdate()->find($r->integer('id'));
                        abort_unless($cod && $cod->received_amount > 0, 422);
                        abort_if(CashMovement::where('cod_settlement_id', $cod->id)->lockForUpdate()->exists(), 409, 'Khoản COD đã vào quỹ.');
                        $this->movement($s, $actor, 'cod', $cod->received_amount, $key, ['cod_settlement_id' => $cod->id]);
                        break;
                    case 'print':
                        $o = $this->receipt($r, $m);
                        $data = $r->validate(['status' => 'required|in:requested,failed,printed', 'error' => 'nullable|string|max:200']);
                        ReceiptPrintLog::create(['order_id' => $o->id, 'pos_terminal_id' => $m->id, 'printed_by' => $actor, 'print_type' => ReceiptPrintLog::where('order_id', $o->id)->exists() ? 'reprint' : 'original', 'attempted_at' => now(), 'status' => $data['status'], 'error_message' => $data['error'] ?? null]);
                        break;
                    case 'return':
                        $o = $this->receipt($r, $m);
                        $data = $r->validate(['reason' => 'required|string|max:190', 'items' => 'required|array|min:1', 'items.*.order_item_id' => 'required|integer|distinct', 'items.*.quantity' => 'required|numeric|decimal:0,3|min:0.001']);
                        $return = app(CartAndCheckoutService::class)->requestReturn((int) $o->customer_id, $actor, ['order_id' => $o->id] + $data);
                        $result['return'] = $return->return_number;
                        break;
                    case 'refund':
                        $ret = OrderReturn::where('receiving_branch_id', $m->branch_id)->whereHas('order', fn ($q) => $q->where('channel', 'pos')->where('branch_id', $m->branch_id))->lockForUpdate()->findOrFail($r->integer('id'));
                        abort_if($ret->requested_by == $actor, 403);
                        if ($ret->status === 'requested') {
                            $ret = $this->orders->approveReturn($ret->id, $actor);
                        }
                        $pay = $ret->order->payments()->firstOrFail();
                        $refund = $this->orders->createRefund(['payment_id' => $pay->id, 'return_id' => $ret->id, 'amount' => $ret->items->sum('approved_refund_amount'), 'reason' => $ret->reason], $actor);
                        if ($pay->method === 'cash') {
                            $this->movement($s, $actor, 'refund', -(int) $refund->amount, $key, ['refund_id' => $refund->id]);
                        }break;
                    case 'close':
                        abort_if(count($s->basket['view']['lines']), 409, 'Cần hoàn tất hoặc xóa giỏ trước khi đóng ca.');
                        $data = $r->validate(['amount' => 'required|integer|min:0|max:99999999999', 'reason' => 'nullable|string|max:200']);
                        $s->expected_closing_cash = $s->opening_cash + $s->cashMovements()->sum('amount_signed');
                        $s->actual_closing_cash = $data['amount'];
                        $s->difference_amount = $s->actual_closing_cash - $s->expected_closing_cash;
                        $s->variance_reason = $data['reason'] ?? null;
                        abort_if($s->difference_amount && ! filled($s->variance_reason), 422, 'Cần lý do chênh lệch.');
                        $s->status = $s->difference_amount ? 'reconciling' : 'closed';
                        $s->closed_by = $actor;
                        $s->closed_at = now();
                        $s->display_hash = $s->pair_hash = null;
                        DB::table('carts')->where('id', $s->basket['cart'])->update(['status' => 'abandoned']);
                        break;
                    case 'approve':
                        abort_if($own || $s->closed_by == $actor, 403, 'Không được tự duyệt chênh lệch.');
                        $s->approval_note = $r->validate(['reason' => 'required|string|max:200'])['reason'];
                        $s->approved_by = $actor;
                        $s->status = 'closed';
                        break;
                    default:
                        $result = $this->sales->apply($s, $m, $r, $action, $actor);
                        if (isset($result['payment'])) {
                            $this->movement($s, $actor, 'sale', $result['amount'], $key, ['payment_id' => $result['payment']]);
                        }
                }
                $s->version++;
            }
            $s->save();
            $m->update(['last_seen_at' => now()]);
            DB::table('pos_operations')->insert(['operation_key' => $key, 'actor_id' => $actor, 'action' => $action, 'pos_terminal_id' => $m->id, 'cashier_shift_id' => $s->id, 'fingerprint' => $hash, 'created_at' => now()]);

            return $this->ok(['shift' => $this->summary($s)] + $result);
        }, 3);
    }

    private function receipt(Request $r, PosTerminal $m): Order
    {
        return Order::where('branch_id', $m->branch_id)->where('channel', 'pos')->where('order_number', $r->validate(['number' => 'required|string'])['number'])->firstOrFail();
    }

    private function movement($shift, $actor, $type, $amount, $key, $extra): void
    {
        CashMovement::create(['cashier_shift_id' => $shift->id, 'type' => $type, 'amount_signed' => $amount, 'created_by' => $actor, 'operation_key' => 'pos:'.$key, 'occurred_at' => now()] + $extra);
    }
}

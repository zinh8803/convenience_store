<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Delivery;
use App\Models\InventoryLot;
use App\Models\Order;
use App\Models\Payment;
use App\Models\StockTransfer;
use App\Services\Admin\OrderManagementService;
use App\Services\Admin\ProcurementAndInventoryService;
use App\Services\Admin\StockConversion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

final class ExtensionController extends ApiController
{
    private const ACCESS = [
        'recipe' => 'inventory.documents.post', 'produce' => 'inventory.documents.post', 'split' => 'inventory.documents.post',
        'route' => 'inventory.transfers.dispatch', 'leg' => 'inventory.transfers.dispatch',
        'handover' => 'deliveries.assign', 'deliver' => 'deliveries.assign', 'return' => 'deliveries.assign',
        'dispute' => 'partners.reconcile', 'settle' => 'partners.reconcile', 'resolve' => 'cod_settlements.store',
        'invoice' => 'payments.record', 'adjust' => 'refunds.store',
    ];

    private function access(Request $r): array
    {
        $id = (int) $r->validate(['branch_id' => 'required|integer|min:1'])['branch_id'];
        $user = $r->user();
        $admin = $user->globalRoles()->where('scope_type', 'global')->where('roles.code', 'chain_admin')->exists();
        $staff = $user->branchUsers()->onDuty()->where('branch_id', $id)->with('roles.permissions')->first();
        $codes = $staff?->roles->where('scope_type', 'branch')->flatMap(fn ($role) => $role->permissions)->pluck('code')->all() ?? [];
        $allowed = array_keys(array_filter(self::ACCESS, fn ($p) => $admin || in_array('admin.'.$p, $codes, true)));
        abort_unless($allowed, 403);

        return [$id, $allowed];
    }

    public function index(Request $r)
    {
        [$id,$allowed] = $this->access($r);
        Branch::where('status', 'active')->findOrFail($id);
        $groups = [['recipe', 'produce', 'split'], ['route', 'leg'], ['handover', 'deliver', 'return', 'dispute', 'resolve', 'settle'], ['invoice', 'adjust']];
        $visible = [];
        foreach ($groups as $group) {
            if (array_intersect($group, $allowed)) {
                $visible = array_merge($visible, $group);
            }
        }
        $query = DB::table('branch_operations')->where('branch_id', $id)->whereIn('kind', $visible);
        if ($r->integer('ref')) {
            $query->where('ref', $r->integer('ref'));
        }
        $rows = $query->latest('id')->paginate(40);
        $rows->through(function ($row) {
            $row->payload = json_decode($row->payload, true);
            unset($row->fingerprint,$row->operation_key);

            return $row;
        });
        $stock = in_array('produce', $allowed);

        return $this->ok(['actions' => $allowed, 'sandbox' => Payment::simulatorEnabled(), 'history' => $rows,
            'recipes' => $stock ? DB::table('branch_operations')->where('branch_id', $id)->where('kind', 'recipe')->latest('id')->get(['id', 'ref', 'payload'])->map(fn ($entry) => ['id' => $entry->id, 'ref' => $entry->ref] + json_decode($entry->payload, true)) : [],
            'transfers' => in_array('route', $allowed) ? StockTransfer::whereHas('fromLocation', fn ($q) => $q->where('branch_id', $id))->whereIn('status', ['draft', 'dispatched'])->latest('id')->get(['id', 'code', 'status']) : [],
            'orders' => array_intersect($allowed, ['handover', 'settle', 'invoice', 'adjust', 'resolve']) ? Order::where('branch_id', $id)
                ->whereIn('status', ['preparing', 'completed'])->latest('id')->limit(100)->get(['id', 'order_number', 'status', 'grand_total']) : [],

            'stock' => $stock ? DB::table('branch_products as bp')
                ->join('stock_locations as s', 's.branch_id', '=', 'bp.branch_id')
                ->join('product_variants as v', 'v.id', '=', 'bp.variant_id')
                ->leftJoin('inventory_balances as b', fn ($q) => $q->on('b.stock_location_id', '=', 's.id')->on('b.variant_id', '=', 'v.id'))
                ->where('bp.branch_id', $id)->where('bp.is_active', true)->where('s.status', 'active')->where('v.status', 'active')
                ->get(['s.id as location', 'v.id', 'v.sku', 'v.name', 'b.on_hand_qty', 'b.reserved_qty']) : [],
            'lots' => $stock ? InventoryLot::forConversion($id)->get(['id', 'variant_id', 'lot_code', 'expires_at']) : [],
        ]);
    }

    public function change(Request $r, string $action, ProcurementAndInventoryService $inventory, OrderManagementService $orders)
    {
        [$id,$allowed] = $this->access($r);
        abort_unless(in_array($action, $allowed, true), 403);
        $r->validate(['key' => 'required|uuid', 'ref' => 'required|integer|min:1']);
        $actor = $r->user()->id;
        $ref = $r->integer('ref');
        $hash = hash_hmac('sha256', json_encode([$actor, $action, $r->all()], JSON_THROW_ON_ERROR), config('app.key'));

        return DB::transaction(function () use ($id, $action, $actor, $ref, $hash, $r, $inventory, $orders) {
            Branch::where('status', 'active')->lockForUpdate()->findOrFail($id);
            $old = DB::table('branch_operations')->where('operation_key', $r->key)->first();
            if ($old) {
                abort_unless(hash_equals($old->fingerprint, $hash), 409);

                return $this->ok(['id' => $old->id, 'replayed' => true]);
            }
            $log = DB::table('branch_operations')->where('branch_id', $id)->where('ref', $ref);
            $payload = match ($action) {
                'recipe','produce','split' => app(StockConversion::class)->execute($r, $action, $id, $ref, $actor, $inventory),
                'route','leg' => $this->route($r, $action, $id, $ref, $log),
                'invoice','adjust' => $this->invoice($r, $action, $id, $ref, $log),
                default => $this->courier($r, $action, $id, $ref, $log, $actor, $orders),
            };
            // A database-backed limiter must commit failed attempts too.
            if ($payload === null) {
                return response()->json(['error' => ['code' => 'INVALID_PROOF', 'message' => 'Mã giao hàng không đúng.']], 422);
            }
            $op = DB::table('branch_operations')->insertGetId(['branch_id' => $id, 'actor_id' => $actor, 'kind' => $action, 'ref' => $ref, 'operation_key' => $r->key, 'fingerprint' => $hash, 'payload' => json_encode($payload, JSON_THROW_ON_ERROR), 'created_at' => now()]);

            return $this->ok(['id' => $op, 'payload' => $payload]);
        }, 3);
    }

    private function route(Request $r, string $action, int $id, int $ref, $log): array
    {
        $transfer = StockTransfer::whereHas('fromLocation', fn ($q) => $q->where('branch_id', $id))->lockForUpdate()->findOrFail($ref);
        $plan = (clone $log)->where('kind', 'route')->first();
        if ($action === 'route') {
            abort_unless(! $plan && $transfer->status === 'draft', 409, 'Chỉ lập lộ trình một lần trước khi xuất kho.');
            $stops = $r->validate(['stops' => 'required|array|list|min:1|max:10', 'stops.*' => 'required|string|max:90|distinct'])['stops'];
            $stops[] = 'Kho nhận #'.$transfer->to_location_id;

            return ['stops' => $stops, 'transfer' => $transfer->code];
        }
        abort_unless($plan && $transfer->status === 'dispatched', 409, 'Cần xuất theo lộ trình trước.');
        $stops = json_decode($plan->payload, true)['stops'];
        $legs = $log->where('kind', 'leg')->get();
        $line = $r->validate(['step' => 'required|integer|min:1', 'cost' => 'required|integer|min:0|max:100000000', 'note' => 'required|string|max:150']);
        abort_unless($r->integer('step') === $legs->count() + 1 && isset($stops[$legs->count()]), 409, 'Sai thứ tự chặng.');

        return $line + ['stop' => $stops[$legs->count()], 'cost_total' => $r->integer('cost') + $legs->sum(fn ($l) => json_decode($l->payload, true)['cost'])];
    }

    private function invoice(Request $r, string $action, int $id, int $ref, $log): array
    {
        abort_unless(Payment::simulatorEnabled(), 403);
        $o = Order::where('branch_id', $id)->lockForUpdate()->findOrFail($ref);
        abort_unless($o->status === 'completed' && $o->payments()->where('status', 'succeeded')->sum('amount') >= $o->grand_total, 409, 'Chỉ phát hành cho đơn hoàn tất đã thu đủ.');
        $previous = $log->whereIn('kind', ['invoice', 'adjust'])->latest('id')->first();
        $base = ['provider' => 'local_simulator', 'number' => 'SIM-'.Str::ulid(), 'order' => $o->order_number];
        $refunds = (int) DB::table('refunds')->whereIn('payment_id', $o->payments()->select('id'))->where('status', 'succeeded')->sum('amount');
        $net = max(0, $o->grand_total - $refunds);
        if ($action === 'invoice') {
            abort_if($previous, 409, 'Đã phát hành.');

            return $base + ['total' => $net, 'shipping' => $o->shipping_fee, 'refunded' => $refunds, 'items' => $o->items()->get(['sku_snapshot', 'name_snapshot', 'quantity', 'unit_price', 'line_total'])];
        }
        abort_unless($previous, 409, 'Chưa phát hành.');
        $last = json_decode($previous->payload, true);
        abort_unless($net < $last['total'], 409, 'Chưa có khoản hoàn mới.');

        return $base + ['total' => $net, 'difference' => $net - $last['total'], 'previous' => $last['number']] + $r->validate(['note' => 'required|string|max:150']);
    }

    private function courier(Request $r, string $action, int $id, int $ref, $log, int $actor, OrderManagementService $orders): ?array
    {
        abort_unless(Payment::simulatorEnabled(), 403);
        $o = Order::where('branch_id', $id)->where('fulfillment_type', 'delivery')->lockForUpdate()->findOrFail($ref);
        $d = Delivery::where('order_id', $ref)->lockForUpdate()->firstOrFail();
        $last = $log->whereIn('kind', ['handover', 'deliver', 'return', 'dispute', 'settle', 'resolve'])->latest('id')->first();
        $expected = (int) $d->cod_expected_amount;
        $base = ['order' => $o->order_number, 'expected' => $expected];
        if (in_array($action, ['dispute', 'settle', 'resolve'], true)) {
            abort_unless($last && $expected > 0 && $last->kind === ($action === 'resolve' ? 'dispute' : 'deliver') && $last->actor_id != $actor, 409, 'Kiểm tra người đối soát và trạng thái COD.');
            $data = $r->validate(['amount' => 'required|integer|min:0|max:'.$expected, 'note' => 'required|string|max:150']);
            abort_unless(($action === 'dispute') === ($r->integer('amount') !== $expected), 422, 'Mở tranh chấp nếu chưa thu đủ.');

            return $base + $data;
        }
        if ($action === 'handover') {
            abort_unless(! $last && in_array($d->status, ['pending', 'offered'], true) && $o->status === 'preparing' && $o->packed_at && ! $d->shipper_shift_id, 409, 'Cần đơn đã đóng gói chưa phân công.');
            $base += $r->validate(['carrier' => 'required|string|max:60', 'tracking' => 'required|string|max:80', 'cost' => 'required|integer|min:0|max:10000000']);
            $d->status = 'partner';
            $d->picked_up_at = now();
        } else {
            abort_unless($last?->kind === 'handover' && $d->status === 'partner', 409);
            if ($action === 'return') {
                $base += $r->validate(['note' => 'required|string|max:150']);
                $d->status = 'returned';
            } else {
                $r->validate(['amount' => 'required|integer|min:0', 'otp' => 'required|string|digits:6']);
                abort_unless($r->integer('amount') === $expected, 422, 'Sai số tiền COD.');
                $key = 'partner-proof:'.$d->id;
                abort_if(RateLimiter::tooManyAttempts($key, 5), 429);
                if (! hash_equals(ShipperDeliveryController::code($d), $r->otp)) {
                    RateLimiter::hit($key, 600);

                    return null;
                }
                $p = $o->payments()->lockForUpdate()->firstOrFail();
                if ($p->method === 'cod') {
                    abort_unless($p->status === 'pending' && $p->amount == $expected, 409);
                    $p->update(['status' => 'succeeded', 'paid_at' => now(), 'provider' => 'partner_simulator']);
                }
                $d->status = 'delivered';
                $d->delivered_at = now();
            }
        }
        $d->version++;
        $d->save();
        $d->events()->create(['actor_id' => $actor, 'event_type' => $action === 'deliver' ? 'otp_verified' : $d->status, 'operation_key' => $r->key, 'occurred_at' => now(), 'note' => $base['note'] ?? 'Giao đối tác mô phỏng']);
        if ($action !== 'handover') {
            $orders->transitionOrderStatus($ref, $action === 'return' ? 'cancelled' : 'completed', $base['note'] ?? null, $actor);
        }

        return $base;
    }
}

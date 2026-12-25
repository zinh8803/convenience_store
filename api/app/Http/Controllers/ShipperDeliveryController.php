<?php

namespace App\Http\Controllers;

use App\Http\Controllers\ShipperSessionController as Shift;
use App\Models\CodSettlement;
use App\Models\Delivery;
use App\Models\Notification;
use App\Models\Order;
use App\Services\Admin\OrderManagementService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;

class ShipperDeliveryController
{
    public function __construct(private OrderManagementService $orders) {}

    public function index(Request $r, ?string $deliveryId = null)
    {
        $staff = $r->attributes->get('shipper');
        $shift = Shift::current($staff->id);
        abort_unless($shift, 403, 'Cần vào ca.');
        $query = Delivery::with('order.addresses')->whereHas('order', fn ($q) => $q->where('branch_id', $staff->branch_id))
            ->where(function ($q) use ($shift) {
                $q->where('shipper_shift_id', $shift->id);
                if ($shift->state === 'ready') {
                    $q->orWhere('status', 'offered');
                }
            });
        if ($r->query('view') === 'OFFERED') {
            $query->where('status', 'offered');
        }
        if ($deliveryId !== null) {
            $query->whereKey($deliveryId);
        }
        $rows = $query->latest('updated_at')->get()->map(function ($d) use ($staff) {
            $a = $d->order->addresses->first();
            $b = $staff->branch;
            $distance = null;
            if ($a?->latitude !== null && $a->longitude !== null && $b->latitude !== null && $b->longitude !== null) {
                $distance = round(111.2 * hypot($a->latitude - $b->latitude, ($a->longitude - $b->longitude) * cos(deg2rad($b->latitude))), 1);
            }
            $result = ['id' => $d->id, 'version' => $d->version, 'status' => $d->status, 'code' => $d->order->order_number, 'area' => $a?->address_snapshot['area'] ?? null, 'km' => $distance, 'cod' => $d->cod_expected_amount, 'scheduled_at' => $d->scheduled_at];
            if (in_array($d->status, ['assigned', 'picked_up', 'failed', 'returning', 'review'])) {
                $result += ['recipient' => $a?->recipient_name, 'phone' => $a?->phone, 'address' => $a?->address_snapshot['line'] ?? null];
            }

            return $result;
        });
        abort_if($deliveryId && $rows->isEmpty(), 404);

        return ['data' => $deliveryId !== null ? $rows->first() : $rows];
    }

    public static function code(Delivery $d): string
    {
        $window = intdiv(now()->timestamp, 600);

        return sprintf('%06d', hexdec(substr(hash_hmac('sha256', "delivery:$d->id:$d->version:$window", config('app.key')), 0, 8)) % 1000000);
    }

    public function proof(string $deliveryId)
    {
        $d = Delivery::findOrFail($deliveryId);
        abort_unless($d->status === 'review', 409);

        return Storage::disk('local')->response($d->events()->where('event_type', 'review')->latest('id')->firstOrFail()->proof_path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function resolve(Request $r, string $deliveryId)
    {
        $r->validate(['resolution' => 'required|string|max:250']);

        return DB::transaction(function () use ($deliveryId, $r) {
            $d = Delivery::findOrFail($deliveryId);
            $settlement = CodSettlement::whereHas('items.codCollection', fn ($q) => $q->where('delivery_id', $d->id))->where('status', 'short')->lockForUpdate()->firstOrFail();
            abort_unless($settlement->branch_id == $d->order->branch_id, 403);
            abort_if($settlement->shipperBranchUser->user_id == $r->user()->id, 403, 'Người thu COD không được tự duyệt chênh lệch.');
            $settlement->forceFill(['status' => 'settled', 'resolved_by' => $r->user()->id, 'resolution' => $r->resolution, 'settled_at' => now()])->save();
            foreach ($settlement->items as $item) {
                $item->codCollection->update(['status' => 'settled']);
            }

            return ['data' => true];
        });
    }

    public function change(Request $r, string $deliveryId, string $action)
    {
        $r->validate(['version' => 'required|integer|min:1', 'key' => 'required|string|min:8|max:100', 'note' => 'nullable|string|max:190']);
        $actor = $r->user()->id;
        $staff = $r->attributes->get('shipper');
        $key = 'trip:'.hash('sha256', json_encode([$actor, $deliveryId, $action, $r->key]));
        $file = null;
        try {
            // Read the immutable link before the transaction so a waiting MySQL request
            // sees the event committed by the holder of the order lock.
            $orderId = Delivery::findOrFail($deliveryId)->order_id;

            return DB::transaction(function () use ($r, $deliveryId, $orderId, $staff, $actor, $action, $key, &$file) {
                $order = Order::lockForUpdate()->findOrFail($orderId);
                $d = Delivery::lockForUpdate()->findOrFail($deliveryId);
                $assignment = $d->assignments()->whereNull('ended_at')->first();
                $shift = null;
                if ($staff) {
                    abort_unless($staff->branch_id == $order->branch_id, 404);
                    $shift = Shift::current($staff->id);
                    abort_unless($shift, 403);
                }
                if ($d->events()->where('operation_key', $key)->exists()) {
                    return ['data' => ['replayed' => true, 'status' => $d->status]];
                }
                abort_unless($d->version == $r->version && in_array($order->status, ['confirmed', 'preparing']), 409, $action === 'claim' ? 'ALREADY_CLAIMED' : 'Chuyến đã thay đổi, hãy tải lại.');
                if ($staff && $action !== 'claim') {
                    abort_unless($d->shipper_shift_id === $shift->id && $assignment?->branch_user_id === $staff->id, 403);
                }
                $note = $r->note;
                $proof = null;
                $event = $action;
                $state = $d->status;
                switch ($action) {
                    case 'offer':
                        abort_unless($order->packed_at && in_array($state, ['pending', 'assigned', 'offered']), 409, 'Cần đóng gói trước khi mở chuyến.');
                        if ($assignment) {
                            $r->validate(['note' => 'required']);
                            $assignment->update(['ended_at' => now(), 'end_reason' => $note]);
                        }
                        $d->status = 'offered';
                        $d->offered_at = now();
                        $d->shipper_shift_id = null;
                        break;
                    case 'claim':
                        abort_unless($shift->state === 'ready' && $state === 'offered' && $order->packed_at, 409, 'ALREADY_CLAIMED');
                        $assignment = $d->assignments()->create(['branch_user_id' => $staff->id, 'assigned_by' => $actor, 'accepted_at' => now(), 'assigned_at' => now()]);
                        $d->status = 'assigned';
                        $d->shipper_shift_id = $shift->id;
                        break;
                    case 'release':
                        $r->validate(['note' => 'required']);
                        abort_unless($state === 'assigned', 409);
                        $assignment->update(['ended_at' => now(), 'end_reason' => $note]);
                        $d->shipper_shift_id = null;
                        $d->status = 'offered';
                        $d->offered_at = now();
                        break;
                    case 'handover':
                        $r->validate(['code' => 'required|string', 'bags' => 'required|integer|min:1|max:999', 'sealed' => 'accepted']);
                        abort_unless($state === 'assigned' && $d->shipper_shift_id && $order->packed_at && $order->order_number === $r->code, 409, 'Sai mã đơn hoặc chưa nhận chuyến.');
                        $owner = Shift::staff()->where('branch_id', $order->branch_id)->find($assignment->branch_user_id);
                        abort_unless($owner && Shift::current($owner->id)?->id === $d->shipper_shift_id && $owner->user_id != $actor, 409, 'Cần shipper đang trong ca và quầy độc lập.');
                        $payment = $order->payments()->lockForUpdate()->firstOrFail();
                        abort_unless($payment->method === 'cod' || $payment->status === 'succeeded', 422);
                        $this->orders->dispatchStock($order, now());
                        $d->status = 'picked_up';
                        $d->picked_up_at = now();
                        $note = "$r->code · $r->bags túi · Đã kiểm niêm phong";
                        break;
                    case 'issues':
                        $r->validate(['reason' => 'required|in:unreachable,refused,damaged,other', 'note' => 'required']);
                        abort_unless($state === 'picked_up', 409);
                        $note = $r->reason.' · '.$note;
                        $d->status = 'failed';
                        $d->failed_at = now();
                        $d->failure_reason = $note;
                        break;
                    case 'retry':
                        $r->validate(['scheduled_at' => 'required|date|after:now', 'note' => 'required']);
                        abort_unless($state === 'failed' && $d->shipper_shift_id, 409);
                        $scheduled = Carbon::parse($r->scheduled_at)->utc();
                        $owner = Shift::staff()->where('branch_id', $order->branch_id)->find($assignment->branch_user_id);
                        $active = $owner ? Shift::current($owner->id) : null;
                        abort_unless($active && $active->id === $d->shipper_shift_id && $scheduled->lt($active->expires_at), 409, 'Cần hẹn trong ca còn hiệu lực hoặc yêu cầu trả hàng về quầy.');
                        $d->scheduled_at = $scheduled;
                        $d->status = 'picked_up';
                        break;
                    case 'return':
                        $r->validate(['note' => 'required']);
                        abort_unless($d->shipper_shift_id && in_array($state, ['failed', 'picked_up']), 409);
                        $d->status = 'returning';
                        break;
                    case 'receive':
                        $r->validate(['note' => 'required', 'checked' => 'accepted', 'restock' => 'required|boolean']);
                        abort_unless($state === 'returning', 409);
                        if ($r->boolean('restock')) {
                            $this->orders->restoreStock($order);
                        }
                        $note = ($r->boolean('restock') ? 'Nhập lại' : 'Không nhập lại').' · '.$note;
                        $d->status = 'returned';
                        break;
                    case 'reject':
                        abort_unless($state === 'review', 409);
                        $r->validate(['note' => 'required']);
                        $d->status = 'failed';
                        $d->failure_reason = $note;
                        $d->failed_at = now();
                        break;
                    case 'approve':
                    case 'complete':
                        abort_unless($state === ($action === 'approve' ? 'review' : 'picked_up') && $d->shipper_shift_id, 409);
                        abort_if($d->scheduled_at?->isFuture(), 409, 'Chưa đến giờ hẹn.');
                        if ($action === 'complete') {
                            $r->validate(['collected_vnd' => 'required|integer|min:0', 'proof' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096']);
                            abort_unless($r->integer('collected_vnd') === $d->cod_expected_amount, 422, 'Tiền thu không khớp.');
                            if ($r->hasFile('proof')) {
                                $file = $proof = $r->file('proof')->store('delivery-proof', 'local');
                                abort_unless($file, 500);
                                $d->status = 'review';
                                $event = 'review';
                                $note = 'Đã xác nhận thu '.$d->cod_expected_amount.' đ';
                                break;
                            }
                            $limit = "otp-trip:$d->id:$d->version";
                            abort_if(RateLimiter::tooManyAttempts($limit, 5), 429);
                            if (! hash_equals(self::code($d), (string) $r->delivery_otp)) {
                                RateLimiter::hit($limit, 600);
                                abort(422, 'Sai mã giao hàng.');
                            }
                            $event = 'otp_verified';
                        } else {
                            abort_if($assignment->branchUser->user_id === $actor, 403);
                            $proof = $d->events()->where('event_type', 'review')->latest('id')->firstOrFail()->proof_path;
                            $event = 'delivered';
                        }
                        $p = $order->payments()->lockForUpdate()->firstOrFail();
                        if ($p->method === 'cod') {
                            abort_unless($p->status !== 'succeeded' && (int) $p->amount === $d->cod_expected_amount && ! $d->codCollections()->exists(), 409);
                            $p->update(['status' => 'succeeded', 'paid_at' => now(), 'received_by' => $assignment->branchUser->user_id]);
                            $collection = $d->codCollections()->make(['payment_id' => $p->id, 'collector_branch_user_id' => $assignment->branch_user_id, 'amount' => $p->amount, 'collected_at' => now(), 'status' => 'collected']);
                            $collection->shipper_shift_id = $d->shipper_shift_id;
                            $collection->save();
                        } else {
                            abort_unless($p->status === 'succeeded' && ! $d->cod_expected_amount, 409);
                        }
                        $d->status = 'delivered';
                        $d->delivered_at = now();
                        break;
                    default:abort(404);
                }
                if (in_array($d->status, ['assigned', 'picked_up', 'review', 'failed', 'returning', 'returned', 'delivered'], true) && $order->customer?->user_id) {
                    $message = match ($d->status) {
                        'assigned' => 'đã có người giao',
                        'picked_up' => $action === 'retry' ? 'đã hẹn lại' : 'đang giao',
                        'review' => 'chờ xác nhận giao',
                        'failed' => 'cần hỗ trợ giao hàng',
                        'returning' => 'đang trả về cửa hàng',
                        'returned' => 'đã trả về cửa hàng',
                        'delivered' => 'đã giao',
                    };
                    Notification::create(['user_id' => $order->customer->user_id, 'type' => 'order_delivery', 'title' => 'Đơn '.$order->order_number.' '.$message, 'data' => ['order_id' => $order->id]]);
                }
                $d->version++;
                $d->save();
                $d->events()->create(['assignment_id' => $assignment?->id, 'actor_id' => $actor, 'event_type' => $event, 'operation_key' => $key, 'occurred_at' => now(), 'note' => $note, 'proof_path' => $proof]);
                if (in_array($d->status, ['delivered', 'returned'])) {
                    $assignment->update(['ended_at' => now(), 'end_reason' => $d->status]);
                    $this->orders->transitionOrderStatus($order->id, $d->status === 'delivered' ? 'completed' : 'cancelled', $note, $actor);
                }

                return ['data' => ['status' => $d->status, 'version' => $d->version]];
            });
        } catch (\Throwable $error) {
            if ($file) {
                Storage::disk('local')->delete($file);
            }throw $error;
        }
    }
}

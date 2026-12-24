<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\BranchUser;
use App\Models\CodCollection;
use App\Models\CodSettlement;
use App\Models\Delivery;
use App\Models\InventoryLot;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\StockLocation;
use App\Models\StockReservation;
use App\Repositories\Contracts\DeliveryRepositoryInterface;
use App\Repositories\Contracts\InfrastructureRepositoryInterface;
use App\Repositories\Contracts\InventoryRepositoryInterface;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Services\Customer\OrderLoyalty;
use App\Services\PartnerPayments;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderManagementService
{
    private const ALLOWED_TRANSITIONS = [
        'pending' => ['confirmed', 'cancelled'],
        'confirmed' => ['preparing', 'completed', 'cancelled'],
        'preparing' => ['completed', 'cancelled'],
        'completed' => [],
        'cancelled' => [],
    ];

    public function __construct(
        private readonly OrderRepositoryInterface $orders,
        private readonly InventoryRepositoryInterface $inventory,
        private readonly DeliveryRepositoryInterface $deliveries,
        private readonly InfrastructureRepositoryInterface $infrastructure,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateOrders(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->orders->paginateOrders($filters, $perPage);
    }

    public function getOrderDetail(int|string $orderId): Order
    {
        return $this->orders->findOrderDetailOrFail($orderId);
    }

    public function transitionOrderStatus(int|string $orderId, string $toStatus, ?string $reason, int $actorId): Order
    {
        return DB::transaction(function () use ($orderId, $toStatus, $reason, $actorId): Order {
            $order = $this->orders->findOrderDetailOrFail($orderId, true);
            $fromStatus = $order->status;
            $allowed = self::ALLOWED_TRANSITIONS[$fromStatus] ?? [];

            if (! in_array($toStatus, $allowed, true)) {
                throw ValidationException::withMessages([
                    'status' => ["Không thể chuyển trạng thái đơn từ '{$fromStatus}' sang '{$toStatus}'."],
                ]);
            }

            $payment = $order->payments->first();
            if ($toStatus !== 'cancelled' && $payment && $payment->method !== 'cod' && $payment->status !== 'succeeded') {
                throw ValidationException::withMessages(['status' => ['Cần xác nhận thanh toán trước khi xử lý đơn.']]);
            }
            $occurredAt = now();

            if ($toStatus === 'completed') {
                if ($order->fulfillment_type === 'delivery' && ($order->delivery?->status !== 'delivered'
                    || ! $order->delivery->events()->where(fn ($q) => $q->where('event_type', 'otp_verified')->orWhere(fn ($proof) => $proof->where('event_type', 'delivered')->whereNotNull('proof_path')))->exists())) {
                    throw ValidationException::withMessages(['status' => ['Cần xác nhận và bằng chứng giao hàng.']]);
                }
                $payment = $order->payments->first();
                if ($payment && $payment->status !== 'succeeded') {
                    abort_unless($order->fulfillment_type === 'pickup' && $payment->method === 'cod', 422, 'Chưa thanh toán.');
                    $payment->update(['status' => 'succeeded', 'paid_at' => now(), 'received_by' => $actorId]);
                }
                if (! $order->delivery?->shipper_shift_id) {
                    $this->dispatchStock($order, $occurredAt);
                }
            } elseif ($toStatus === 'cancelled') {
                if ($order->delivery && $order->delivery->status !== 'returned') {
                    abort_unless(in_array($order->delivery->status, ['pending', 'offered', 'assigned'], true), 422, 'Cần xác nhận hàng đã trả về cửa hàng.');
                    $delivery = $order->delivery;
                    $assignment = $delivery->assignments()->whereNull('ended_at')->lockForUpdate()->first();
                    $assignment?->update(['ended_at' => $occurredAt, 'end_reason' => 'Đơn đã hủy']);
                    $delivery->version++;
                    $delivery->status = 'cancelled';
                    $delivery->save();
                    $delivery->events()->create([
                        'assignment_id' => $assignment?->id, 'actor_id' => $actorId,
                        'event_type' => 'cancelled', 'occurred_at' => $occurredAt,
                        'operation_key' => "delivery:{$delivery->id}:cancelled",
                    ]);
                }
                DB::table('coupon_redemptions')->where('order_id', $order->id)->update(['status' => 'released']);
                $this->releaseOrderReservations($order, $occurredAt);
            }

            $updatePayload = ['status' => $toStatus];
            if ($toStatus === 'cancelled') {
                $updatePayload['cancelled_at'] = $occurredAt;
                $updatePayload['cancel_reason'] = $reason;
            }

            $order->fill($updatePayload)->save();
            if (in_array($toStatus, ['completed', 'cancelled'], true)) {
                app(OrderLoyalty::class)->finish($order, $toStatus === 'completed');
            }

            $this->orders->recordStatusHistory([
                'order_id' => $order->id,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'changed_by' => $actorId,
                'reason' => $reason,
                'occurred_at' => $occurredAt,
            ]);

            $this->infrastructure->enqueueOutboxEvent([
                'event_type' => "order.{$toStatus}",
                'aggregate_type' => 'order',
                'aggregate_id' => (string) $order->id,
                'payload_json' => ['order_id' => $order->id, 'status' => $toStatus],
                'status' => 'pending',
                'attempts' => 0,
                'available_at' => $occurredAt,
            ]);

            return $this->orders->findOrderDetailOrFail($order->id);
        });
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateReturns(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->orders->paginateReturns($filters, $perPage);
    }

    public function approveReturn(int|string $returnId, int $approvedBy): OrderReturn
    {
        return DB::transaction(function () use ($returnId, $approvedBy): OrderReturn {
            $orderReturn = $this->orders->findReturnOrFail($returnId, true);
            abort_if((int) $orderReturn->requested_by === $approvedBy, 403, 'Không được tự duyệt phiếu trả.');

            if (! in_array($orderReturn->status, ['requested', 'approved'], true)) {
                throw ValidationException::withMessages([
                    'status' => ["Phiếu trả hàng ở trạng thái '{$orderReturn->status}' không thể duyệt nhập kho."],
                ]);
            }

            $occurredAt = now();
            $sellLocation = StockLocation::query()
                ->where('branch_id', $orderReturn->receiving_branch_id)
                ->where('type', 'sales')
                ->where('status', 'active')
                ->first();

            $restockItems = $orderReturn->items->filter(fn ($i) => $i->disposition === 'restock');

            if ($restockItems->isNotEmpty() && $sellLocation !== null) {
                $doc = $this->inventory->createDocument([
                    'code' => 'RT-IN-'.strtoupper(Str::random(8)),
                    'type' => 'return_receipt',
                    'branch_id' => $orderReturn->receiving_branch_id,
                    'return_id' => $orderReturn->id,
                    'status' => 'posted',
                    'reason' => "Nhập lại kho từ phiếu trả {$orderReturn->return_number}",
                    'created_by' => $approvedBy,
                    'approved_by' => $approvedBy,
                    'posted_at' => $occurredAt,
                ]);

                foreach ($restockItems as $retItem) {
                    $variantId = (int) $retItem->orderItem->variant_id;
                    $docItem = $this->inventory->createDocumentItem([
                        'inventory_document_id' => $doc->id,
                        'stock_location_id' => $sellLocation->id,
                        'variant_id' => $variantId,
                        'lot_id' => null,
                        'quantity' => $retItem->quantity,
                        'return_item_id' => $retItem->id,
                    ]);

                    $balance = $this->inventory->getOrCreateLockedBalance($sellLocation->id, $variantId);
                    $newQty = (float) $balance->on_hand_qty + (float) $retItem->quantity;
                    $balance->fill(['on_hand_qty' => number_format($newQty, 3, '.', '')])->save();

                    $this->inventory->recordMovement([
                        'inventory_balance_id' => $balance->id,
                        'lot_id' => null,
                        'document_item_id' => $docItem->id,
                        'order_item_id' => null,
                        'quantity_delta' => $retItem->quantity,
                        'movement_type' => 'return_receipt',
                        'operation_key' => "return_receipt:{$retItem->id}",
                        'occurred_at' => $occurredAt,
                    ]);
                }
            }

            $orderReturn->fill([
                'status' => 'completed',
                'approved_by' => $approvedBy,
                'received_at' => $occurredAt,
            ])->save();

            return $orderReturn->refresh()->load(['order', 'receivingBranch', 'items.orderItem', 'refunds']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createRefund(array $data, int $actorId, ?string $key = null): Refund
    {
        return DB::transaction(function () use ($data, $actorId, $key): Refund {
            $payment = $this->orders->findPaymentOrFail($data['payment_id'], true);

            if ($payment->status !== 'succeeded') {
                throw ValidationException::withMessages([
                    'payment_id' => ['Chỉ có thể hoàn tiền trên giao dịch thanh toán đã thành công (succeeded).'],
                ]);
            }

            $async = in_array($payment->provider, PartnerPayments::CHANNELS, true);
            abort_if($async && ! Payment::simulatorEnabled(), 403);
            $reference = $data['provider_refund_id'] ?? null;
            if ($async) {
                abort_if(blank($key) || strlen($key) > 120, 422, 'Cần Idempotency-Key cho mỗi lần hoàn tiền.');
                // The payment row is locked. A retry must find the same refund even after completion.
                $reference = 'sim-'.hash('sha256', $payment->id.':'.$key);
                $previous = $payment->refunds()->where('provider_refund_id', $reference)->first();
                if ($previous) {
                    abort_unless((int) $previous->requested_by === $actorId
                        && $previous->amount === (int) $data['amount']
                        && (int) $previous->return_id === (int) ($data['return_id'] ?? 0)
                        && $previous->reason === $data['reason'], 409, 'Mã yêu cầu hoàn tiền đã được dùng với dữ liệu khác.');

                    return $previous->load(['payment.order', 'orderReturn']);
                }
            }

            $return = null;
            if (! empty($data['return_id'])) {
                $return = $this->orders->findReturnOrFail($data['return_id'], true);
                abort_unless($return->status === 'completed' && (int) $return->order_id === (int) $payment->order_id
                    && (int) $return->requested_by !== $actorId && ! $return->refunds()->exists()
                    && (int) $data['amount'] === (int) $return->items->sum('approved_refund_amount'), 422, 'Phiếu trả không hợp lệ hoặc số tiền không khớp.');
            } else {
                abort_unless($payment->order->status === 'cancelled', 422, 'Cần phiếu trả đã duyệt.');
            }
            $alreadyRefunded = (int) $payment->refunds()
                ->whereIn('status', ['succeeded', 'pending'])
                ->sum('amount');

            $maxRefundable = (int) $payment->amount - $alreadyRefunded;
            $requestedAmount = (int) $data['amount'];

            if ($requestedAmount <= 0 || $requestedAmount > $maxRefundable) {
                throw ValidationException::withMessages([
                    'amount' => ["Số tiền hoàn ({$requestedAmount}) vượt quá số còn được hoàn ({$maxRefundable})."],
                ]);
            }

            $occurredAt = now();
            $refund = $this->orders->createRefund([
                'payment_id' => $payment->id,
                'return_id' => $data['return_id'] ?? null,
                'amount' => $requestedAmount,
                'currency' => $payment->currency,
                'status' => $async ? 'pending' : 'succeeded',
                'reason' => $data['reason'],
                'provider_refund_id' => $reference,
                'requested_by' => $actorId,
                'approved_by' => $actorId,
                'completed_at' => $async ? null : $occurredAt,
            ]);

            $this->infrastructure->recordAudit([
                'actor_id' => $actorId,
                'branch_id' => (int) $payment->order->branch_id,
                'action' => 'refund.approved',
                'entity_type' => 'refund',
                'entity_id' => (string) $refund->id,
                'before_json' => null,
                'after_json' => ['amount' => $refund->amount, 'status' => $refund->status],
                'occurred_at' => $occurredAt,
            ]);

            if ($return && ! $async) {
                app(OrderLoyalty::class)->refund($return, $refund->id);
            }

            return $refund->load(['payment.order', 'orderReturn']);
        });
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateDeliveries(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->deliveries->paginateDeliveries($filters, $perPage);
    }

    public function assignShipper(int|string $deliveryId, int $branchUserId, int $assignedBy): Delivery
    {
        return DB::transaction(function () use ($deliveryId, $branchUserId, $assignedBy): Delivery {
            $delivery = $this->deliveries->findDeliveryOrFail($deliveryId, true);
            abort_if($delivery->shipper_shift_id, 409);
            $delivery->version++;
            $now = now();
            abort_unless(in_array($delivery->status, ['pending', 'assigned', 'failed'], true)
                && in_array($delivery->order->status, ['confirmed', 'preparing'], true), 409, 'Đơn chưa sẵn sàng giao.');
            abort_unless(BranchUser::whereKey($branchUserId)->where('branch_id', $delivery->order->branch_id)
                ->onDuty()->whereHas('roles', fn ($q) => $q->where('roles.code', 'shipper'))->exists(), 422, 'Cần nhân viên giao hàng đang làm việc tại chi nhánh.');
            $delivery->assignments()->whereNull('ended_at')->update([
                'ended_at' => $now,
                'end_reason' => 'Điều phối lại shipper',
            ]);

            $assignment = $this->deliveries->createAssignment([
                'delivery_id' => $delivery->id,
                'branch_user_id' => $branchUserId,
                'assigned_by' => $assignedBy,
                'assigned_at' => $now,
            ]);

            $delivery->fill(['status' => 'assigned'])->save();

            $this->deliveries->recordEvent([
                'delivery_id' => $delivery->id,
                'assignment_id' => $assignment->id,
                'event_type' => 'assigned',
                'actor_id' => $assignedBy,
                'occurred_at' => $now,
                'note' => 'Đã phân công nhân viên giao hàng',
                'operation_key' => "delivery:{$delivery->id}:assign:{$assignment->id}",
            ]);

            return $this->deliveries->findDeliveryOrFail($delivery->id);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createCodSettlement(array $data, int $receivedBy): CodSettlement
    {
        return DB::transaction(function () use ($data, $receivedBy): CodSettlement {
            $collections = CodCollection::query()
                ->whereIn('id', $data['cod_collection_ids'])
                ->where('collector_branch_user_id', (int) $data['shipper_branch_user_id'])
                ->where('status', 'collected')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($collections->count() !== count(array_unique($data['cod_collection_ids'])) || $collections->contains(fn ($c) => (int) $c->delivery->order->branch_id !== (int) $data['branch_id'])) {
                throw ValidationException::withMessages([
                    'cod_collection_ids' => ['Không tìm thấy khoản thu COD hợp lệ để đối soát.'],
                ]);
            }

            abort_if($collections->first()->collectorBranchUser->user_id == $receivedBy, 403, 'Người thu COD không được tự xác nhận nộp tiền.');
            $expectedAmount = (int) $collections->sum('amount');
            $receivedAmount = (int) $data['received_amount'];

            abort_if($collections->pluck('shipper_shift_id')->uniqueStrict()->count() > 1, 422, 'Không gộp nhiều ca.');
            abort_if($receivedAmount > $expectedAmount, 422, 'Số thực nhận vượt số phải thu.');
            $short = $receivedAmount < $expectedAmount;
            $remaining = $receivedAmount;
            $settlement = $this->deliveries->createCodSettlement([
                'branch_id' => (int) $data['branch_id'],
                'shipper_branch_user_id' => (int) $data['shipper_branch_user_id'],
                'status' => $short ? 'short' : 'settled',
                'expected_amount' => $expectedAmount,
                'received_amount' => $receivedAmount,
                'difference_amount' => $receivedAmount - $expectedAmount,
                'received_by' => $receivedBy,
                'settled_at' => $short ? null : now(),
                'note' => $data['note'] ?? null,
            ]);

            foreach ($collections as $collection) {
                $allocated = min($remaining, $collection->amount);
                $remaining -= $allocated;
                $collection->update(['status' => $short ? 'short' : 'settled']);
                $this->deliveries->createCodSettlementItem([
                    'cod_settlement_id' => $settlement->id,
                    'cod_collection_id' => $collection->id,
                    'expected_amount' => $collection->amount,
                    'allocated_received_amount' => $allocated,
                ]);
            }

            return $settlement->load(['branch', 'shipperBranchUser.user', 'items.codCollection']);
        });
    }

    public function restoreStock(Order $order): void
    {
        foreach (StockReservation::where('status', 'consumed')->whereHas('orderItem', fn ($q) => $q->where('order_id', $order->id))->lockForUpdate()->get() as $res) {
            $balance = $this->inventory->findOrFail($res->inventory_balance_id, [], true);
            $balance->increment('on_hand_qty', $res->quantity);
            if ($res->lot_id) {
                $this->inventory->getOrCreateLockedLotBalance($balance->id, $res->lot_id)->increment('on_hand_qty', $res->quantity);
            }
            $this->inventory->recordMovement(['inventory_balance_id' => $balance->id, 'lot_id' => $res->lot_id, 'document_item_id' => null, 'order_item_id' => $res->order_item_id, 'quantity_delta' => $res->quantity, 'movement_type' => 'delivery_return', 'operation_key' => "delivery-return:res:$res->id", 'occurred_at' => now()]);
            $res->update(['status' => 'returned']);
        }
    }

    public function dispatchStock(Order $order, CarbonInterface $occurredAt): void
    {
        $reservations = $this->inventory->listActiveReservationsForOrder($order->id, true);
        if ($order->delivery?->shipper_shift_id) {
            abort_if($reservations->isEmpty(), 409, 'Không còn hàng giữ cho chuyến.');
        }

        foreach ($reservations as $res) {
            $balance = $this->inventory->findOrFail($res->inventory_balance_id, [], true);
            $qty = (float) $res->quantity;
            abort_if((float) $balance->on_hand_qty < $qty || (float) $balance->reserved_qty < $qty, 409, 'Thiếu tồn kho đã giữ.');
            $balance->fill([
                'on_hand_qty' => number_format(max(0, (float) $balance->on_hand_qty - $qty), 3, '.', ''),
                'reserved_qty' => number_format(max(0, (float) $balance->reserved_qty - $qty), 3, '.', ''),
            ])->save();

            if ($res->lot_id !== null) {
                abort_unless(InventoryLot::whereKey($res->lot_id)->where('status', 'active')
                    ->where(fn ($query) => $query->whereNull('expires_at')->orWhereDate('expires_at', '>=', today($order->branch->timezone ?: 'Asia/Ho_Chi_Minh')->toDateString()))->lockForUpdate()->first(), 422, 'Lô đã hết hạn hoặc bị cách ly.');
                $lotBalance = $this->inventory->getOrCreateLockedLotBalance($balance->id, (int) $res->lot_id);
                abort_if((float) $lotBalance->on_hand_qty < $qty || (float) $lotBalance->reserved_qty < $qty, 409, 'Thiếu tồn lô đã giữ.');
                $lotBalance->fill([
                    'on_hand_qty' => number_format(max(0, (float) $lotBalance->on_hand_qty - $qty), 3, '.', ''),
                    'reserved_qty' => number_format(max(0, (float) $lotBalance->reserved_qty - $qty), 3, '.', ''),
                ])->save();
            }

            $res->fill([
                'status' => 'consumed',
                'consumed_at' => $occurredAt,
            ])->save();

            $this->inventory->recordMovement([
                'inventory_balance_id' => $balance->id,
                'lot_id' => $res->lot_id,
                'document_item_id' => null,
                'order_item_id' => $res->order_item_id,
                'quantity_delta' => number_format(-$qty, 3, '.', ''),
                'movement_type' => 'sale',
                'operation_key' => "sale:res:{$res->id}",
                'occurred_at' => $occurredAt,
            ]);
        }
    }

    private function releaseOrderReservations(Order $order, CarbonInterface $occurredAt): void
    {
        $reservations = $this->inventory->listActiveReservationsForOrder($order->id, true);

        foreach ($reservations as $res) {
            $balance = $this->inventory->findOrFail($res->inventory_balance_id, [], true);
            $qty = (float) $res->quantity;

            $balance->fill([
                'reserved_qty' => number_format(max(0, (float) $balance->reserved_qty - $qty), 3, '.', ''),
            ])->save();

            if ($res->lot_id !== null) {
                $lotBalance = $this->inventory->getOrCreateLockedLotBalance($balance->id, (int) $res->lot_id);
                $lotBalance->fill([
                    'reserved_qty' => number_format(max(0, (float) $lotBalance->reserved_qty - $qty), 3, '.', ''),
                ])->save();
            }

            $res->fill([
                'status' => 'released',
                'released_at' => $occurredAt,
            ])->save();
        }
    }
}

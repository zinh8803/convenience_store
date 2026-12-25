<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\InventoryDocument;
use App\Models\InventoryLot;
use App\Models\PurchaseOrder;
use App\Models\StockCount;
use App\Models\StockCountItem;
use App\Models\StockLocation;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\Supplier;
use App\Repositories\Contracts\CatalogRepositoryInterface;
use App\Repositories\Contracts\InfrastructureRepositoryInterface;
use App\Repositories\Contracts\InventoryRepositoryInterface;
use App\Repositories\Contracts\SupplierRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProcurementAndInventoryService
{
    public function __construct(
        private readonly SupplierRepositoryInterface $suppliers,
        private readonly InventoryRepositoryInterface $inventory,
        private readonly CatalogRepositoryInterface $catalog,
        private readonly InfrastructureRepositoryInterface $infrastructure,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateSuppliers(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->suppliers->paginateSuppliers($filters, $perPage);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createSupplier(array $data): Supplier
    {
        /** @var Supplier $supplier */
        $supplier = $this->suppliers->create([
            'code' => strtoupper(trim((string) $data['code'])),
            'name' => $data['name'],
            'tax_code' => $data['tax_code'] ?? null,
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? null,
            'address' => $data['address'] ?? null,
            'status' => $data['status'] ?? 'active',
        ]);

        return $supplier;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginatePurchaseOrders(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->suppliers->paginatePurchaseOrders($filters, $perPage);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createPurchaseOrder(array $data, int $createdBy): PurchaseOrder
    {
        return DB::transaction(function () use ($data, $createdBy): PurchaseOrder {
            $po = $this->suppliers->createPurchaseOrder([
                'code' => $data['code'] ?? ('PO-'.strtoupper(Str::random(8))),
                'branch_id' => (int) $data['branch_id'],
                'supplier_id' => (int) $data['supplier_id'],
                'status' => $data['status'] ?? 'draft',
                'ordered_at' => $data['ordered_at'] ?? now(),
                'expected_at' => $data['expected_at'] ?? null,
                'created_by' => $createdBy,
                'approved_by' => ($data['status'] ?? 'draft') === 'approved' ? $createdBy : null,
            ]);

            foreach ($data['items'] as $item) {
                $qty = (float) $item['quantity'];
                $unitCost = (float) $item['unit_cost'];
                $discount = (int) ($item['discount_amount'] ?? 0);
                $tax = (int) ($item['tax_amount'] ?? 0);
                $lineTotal = (int) round($qty * $unitCost) - $discount + $tax;

                $this->suppliers->createPurchaseOrderItem([
                    'purchase_order_id' => $po->id,
                    'variant_id' => (int) $item['variant_id'],
                    'quantity' => number_format($qty, 3, '.', ''),
                    'unit_cost' => number_format($unitCost, 6, '.', ''),
                    'discount_amount' => $discount,
                    'tax_amount' => $tax,
                    'line_total' => max(0, $lineTotal),
                ]);
            }

            return $po->load(['branch', 'supplier', 'items.variant']);
        });
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateBalances(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->inventory->paginateBalances($filters, $perPage);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function upsertLot(array $data): InventoryLot
    {
        $variant = $this->catalog->findVariantOrFail($data['variant_id']);

        if ($variant->track_expiry && empty($data['expires_at'])) {
            throw ValidationException::withMessages([
                'expires_at' => ['SKU này yêu cầu bắt buộc nhập hạn sử dụng (expires_at) cho lô hàng.'],
            ]);
        }

        return $this->inventory->upsertLot((int) $variant->id, trim((string) $data['lot_code']), [
            'manufactured_at' => $data['manufactured_at'] ?? null,
            'expires_at' => $data['expires_at'] ?? null,
            'status' => $data['status'] ?? 'active',
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateDocuments(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->inventory->paginateDocuments($filters, $perPage);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createInventoryDocument(array $data, int $createdBy): InventoryDocument
    {
        return DB::transaction(function () use ($data, $createdBy): InventoryDocument {
            if (! empty($data['purchase_order_id']) && ! DB::table('purchase_orders')->where('id', $data['purchase_order_id'])->where('branch_id', $data['branch_id'])->exists()) {
                throw ValidationException::withMessages(['purchase_order_id' => ['Đơn mua không thuộc chi nhánh này.']]);
            }
            $shouldPost = ($data['status'] ?? 'draft') === 'posted';

            $document = $this->inventory->createDocument([
                'code' => $data['code'] ?? ('INV-'.strtoupper(Str::random(8))),
                'type' => $data['type'],
                'branch_id' => (int) $data['branch_id'],
                'supplier_id' => $data['supplier_id'] ?? null,
                'purchase_order_id' => $data['purchase_order_id'] ?? null,
                'stock_transfer_id' => $data['stock_transfer_id'] ?? null,
                'return_id' => $data['return_id'] ?? null,
                'status' => 'draft',
                'reason' => $data['reason'] ?? null,
                'created_by' => $createdBy,
                'approved_by' => null,
                'posted_at' => null,
            ]);

            foreach ($data['items'] as $item) {
                if (! StockLocation::whereKey($item['stock_location_id'])->where('branch_id', $data['branch_id'])->exists()) {
                    throw ValidationException::withMessages(['items' => ['Vị trí kho không thuộc chi nhánh của chứng từ.']]);
                }
                if (! empty($item['purchase_order_item_id']) && (empty($data['purchase_order_id']) || ! DB::table('purchase_order_items')->where('id', $item['purchase_order_item_id'])->where('purchase_order_id', $data['purchase_order_id'])->exists())) {
                    throw ValidationException::withMessages(['items' => ['Dòng hàng không thuộc đơn mua.']]);
                }
                $variant = $this->catalog->findVariantOrFail($item['variant_id']);
                if (! empty($item['lot_id']) && ! InventoryLot::whereKey($item['lot_id'])->where('variant_id', $variant->id)->exists()) {
                    throw ValidationException::withMessages(['lot_id' => ['Lô không thuộc SKU đã chọn.']]);
                }
                if (($variant->track_lot || $variant->track_expiry) && empty($item['lot_id'])) {
                    throw ValidationException::withMessages([
                        'items' => ["SKU {$variant->sku} theo dõi lô, bắt buộc cung cấp lot_id."],
                    ]);
                }

                $this->inventory->createDocumentItem([
                    'inventory_document_id' => $document->id,
                    'stock_location_id' => (int) $item['stock_location_id'],
                    'variant_id' => (int) $variant->id,
                    'lot_id' => $item['lot_id'] ?? null,
                    'quantity' => number_format((float) $item['quantity'], 3, '.', ''),
                    'unit_cost' => isset($item['unit_cost']) ? number_format((float) $item['unit_cost'], 6, '.', '') : null,
                    'purchase_order_item_id' => $item['purchase_order_item_id'] ?? null,
                    'stock_transfer_item_id' => $item['stock_transfer_item_id'] ?? null,
                ]);
            }

            if ($shouldPost) {
                return $this->postInventoryDocument($document->id, $createdBy);
            }

            return $document->load(['branch', 'supplier', 'items.variant', 'items.lot']);
        });
    }

    public function postInventoryDocument(int|string $documentId, int $approvedBy): InventoryDocument
    {
        return DB::transaction(function () use ($documentId, $approvedBy): InventoryDocument {
            $document = $this->inventory->findDocumentOrFail($documentId, true);

            if ($document->status === 'posted') {
                throw ValidationException::withMessages([
                    'status' => ['Chứng từ kho đã posted, không được ghi sổ lặp lại.'],
                ]);
            }

            if ($document->status === 'cancelled') {
                throw ValidationException::withMessages([
                    'status' => ['Chứng từ kho đã hủy, không thể ghi sổ.'],
                ]);
            }

            $inboundTypes = ['receipt', 'return_receipt', 'adjustment_in', 'transfer_in'];
            $sign = in_array($document->type, $inboundTypes, true) ? 1 : -1;
            $movementTypeMap = [
                'receipt' => 'receipt',
                'return_receipt' => 'return_receipt',
                'adjustment_in' => 'adjustment',
                'adjustment_out' => 'adjustment',
                'transfer_in' => 'transfer',
                'transfer_out' => 'transfer',
            ];
            $movementType = $movementTypeMap[$document->type] ?? 'adjustment';
            $occurredAt = now();

            foreach ($document->items as $docItem) {
                $balance = $this->inventory->getOrCreateLockedBalance(
                    (int) $docItem->stock_location_id,
                    (int) $docItem->variant_id
                );

                $delta = $sign * (float) $docItem->quantity;
                $newOnHand = (float) $balance->on_hand_qty + $delta;

                if ($newOnHand < (float) $balance->reserved_qty - 0.0001) {
                    throw ValidationException::withMessages([
                        'quantity' => ["Tồn kho tại vị trí #{$balance->stock_location_id} không đủ để xuất."],
                    ]);
                }

                $balance->fill(['on_hand_qty' => number_format($newOnHand, 3, '.', '')])->save();

                if ($docItem->lot_id !== null) {
                    $lotBalance = $this->inventory->getOrCreateLockedLotBalance($balance->id, (int) $docItem->lot_id);
                    $newLotOnHand = (float) $lotBalance->on_hand_qty + $delta;

                    if ($newLotOnHand < (float) $lotBalance->reserved_qty - 0.0001) {
                        throw ValidationException::withMessages([
                            'lot_id' => ["Tồn của lô #{$docItem->lot_id} không đủ để xuất."],
                        ]);
                    }

                    $lotBalance->fill(['on_hand_qty' => number_format($newLotOnHand, 3, '.', '')])->save();
                }

                $lotSuffix = $docItem->lot_id !== null ? ":lot:{$docItem->lot_id}" : ':nolot';
                $this->inventory->recordMovement([
                    'inventory_balance_id' => $balance->id,
                    'lot_id' => $docItem->lot_id,
                    'document_item_id' => $docItem->id,
                    'order_item_id' => null,
                    'quantity_delta' => number_format($delta, 3, '.', ''),
                    'movement_type' => $movementType,
                    'operation_key' => "{$document->type}:doc_item:{$docItem->id}{$lotSuffix}",
                    'occurred_at' => $occurredAt,
                ]);
            }

            $document->fill([
                'status' => 'posted',
                'approved_by' => $approvedBy,
                'posted_at' => $occurredAt,
            ])->save();

            $this->infrastructure->recordAudit([
                'actor_id' => $approvedBy,
                'branch_id' => (int) $document->branch_id,
                'action' => 'inventory_document.posted',
                'entity_type' => 'inventory_document',
                'entity_id' => (string) $document->id,
                'before_json' => null,
                'after_json' => ['code' => $document->code, 'type' => $document->type],
                'occurred_at' => $occurredAt,
            ]);

            return $document->refresh()->load(['branch', 'supplier', 'items.variant', 'items.lot']);
        });
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateTransfers(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->inventory->paginateTransfers($filters, $perPage);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createTransfer(array $data, int $createdBy): StockTransfer
    {
        if ((int) $data['from_location_id'] === (int) $data['to_location_id']) {
            throw ValidationException::withMessages([
                'to_location_id' => ['Vị trí gửi và vị trí nhận của phiếu chuyển kho phải khác nhau.'],
            ]);
        }

        return DB::transaction(function () use ($data, $createdBy): StockTransfer {
            $this->validateTransfer($data['from_location_id'], $data['to_location_id'], $data['items']);
            $transfer = $this->inventory->createTransfer([
                'code' => $data['code'] ?? ('TR-'.strtoupper(Str::random(8))),
                'from_location_id' => (int) $data['from_location_id'],
                'to_location_id' => (int) $data['to_location_id'],
                'status' => 'draft',
                'created_by' => $createdBy,
            ]);

            foreach ($data['items'] as $item) {
                StockTransferItem::query()->create([
                    'stock_transfer_id' => $transfer->id,
                    'variant_id' => (int) $item['variant_id'],
                    'lot_id' => $item['lot_id'] ?? null,
                    'requested_qty' => number_format((float) $item['requested_qty'], 3, '.', ''),
                    'dispatched_qty' => '0.000',
                    'received_qty' => '0.000',
                ]);
            }

            return $transfer->load(['fromLocation', 'toLocation', 'items.variant', 'items.lot']);
        });
    }

    private function validateTransfer(int|string $from, int|string $to, array $items): void
    {
        $locations = StockLocation::whereIn('id', [$from, $to])->where('status', 'active')->whereHas('branch', fn ($q) => $q->where('status', 'active'))->get();
        abort_unless($locations->pluck('branch_id')->unique()->count() === 2, 422, 'Chọn hai kho hoạt động thuộc hai chi nhánh khác nhau.');
        $seen = [];
        foreach ($items as $item) {
            $variant = $this->catalog->findVariantOrFail($item['variant_id']);
            $lot = $item['lot_id'] ?? null;
            $key = $variant->id.':'.(int) $lot;
            $qty = (float) $item['requested_qty'];
            abort_if(isset($seen[$key]), 422, 'SKU và lô bị trùng trên phiếu.');
            $seen[$key] = true;
            abort_if($variant->status !== 'active' || $qty <= 0 || (! $variant->unit->allows_fraction && floor($qty) !== $qty), 422, 'SKU ngừng hoạt động hoặc số lượng không hợp lệ.');
            abort_if(($variant->track_lot || $variant->track_expiry) !== (bool) $lot, 422, 'Kiểm tra thông tin lô của SKU.');
            $balance = DB::table('inventory_balances')->where('stock_location_id', $from)->where('variant_id', $variant->id)->first();
            abort_if(! $balance || $qty > round($balance->on_hand_qty - $balance->reserved_qty, 3), 422, 'Không đủ tồn khả dụng cho '.$variant->sku);
            if ($lot) {
                $available = DB::table('inventory_lot_balances as b')->join('inventory_lots as l', 'l.id', '=', 'b.lot_id')
                    ->where('b.inventory_balance_id', $balance->id)->where('l.id', $lot)->where('l.variant_id', $variant->id)
                    ->where('l.status', 'active')->where(fn ($q) => $q->whereNull('l.expires_at')->orWhereDate('l.expires_at', '>', today()))
                    ->first(['b.on_hand_qty', 'b.reserved_qty']);
                abort_unless($available && round($available->on_hand_qty - $available->reserved_qty, 3) >= $qty, 422, 'Lô không khả dụng hoặc không đủ hàng.');
            }
        }
    }

    public function transitionTransfer(int $id, string $action, int $actor, array $data = []): StockTransfer
    {
        return DB::transaction(function () use ($id, $action, $actor, $data) {
            $transfer = StockTransfer::lockForUpdate()->findOrFail($id);
            if ($action === 'receive') {
                $route = DB::table('branch_operations')->where('kind', 'route')->where('ref', $id)->value('payload');
                if ($route) {
                    $legs = DB::table('branch_operations')->where('kind', 'leg')->where('ref', $id)->count();
                    abort_unless($legs === count(json_decode($route, true)['stops']), 409, 'Chưa hoàn thành lộ trình.');
                }
            }
            $states = match ($action) {
                'receive' => ['dispatched', 'partial'],
                'resolve' => ['shortage'],
                'dispatch','cancel' => ['draft'],
                default => [],
            };
            abort_unless(in_array($transfer->status, $states, true), 409, 'Trạng thái phiếu đã thay đổi. Hãy tải lại.');
            if ($action === 'cancel') {
                $transfer->update(['status' => 'cancelled']);

                return $transfer;
            }
            $items = $transfer->items()->with('variant.unit')->orderBy('variant_id')->orderBy('lot_id')->lockForUpdate()->get();
            abort_if($items->isEmpty(), 422, 'Phiếu trống.');
            if ($action === 'dispatch') {
                $this->validateTransfer($transfer->from_location_id, $transfer->to_location_id, $items->toArray());
                $lines = [];
                foreach ($items as $item) {
                    $item->update(['dispatched_qty' => $item->requested_qty]);
                    $lines[] = $this->transferLine($item, $transfer->from_location_id, $item->requested_qty);
                }
                $this->postTransfer($transfer, $transfer->fromLocation, $lines, $actor, 'transfer_out');
                $transfer->update(['status' => 'dispatched', 'dispatched_at' => now()]);

                return $transfer;
            }

            // A stale screen must never acknowledge a second delivery by replaying the same request.
            $revision = $transfer->events()->count();
            $legacy = $action === 'receive' && $data === [];
            abort_if(($legacy && $revision > 0) || (! $legacy && (int) ($data['version'] ?? -1) !== $revision), 409, 'Phiếu đã cập nhật. Hãy tải lại trước khi xác nhận.');
            $resolve = $action === 'resolve';
            $kind = $resolve ? $data['decision'] : (($data['report_shortage'] ?? false) ? 'shortage' : 'receive');
            if ($resolve) {
                abort_if($transfer->events()->latest('id')->value('actor_id') === $actor, 403, 'Người báo thiếu không được tự xử lý chênh lệch.');
            }
            $input = collect($data['items'] ?? [])->keyBy(fn ($line) => (int) $line['item_id']);
            abort_if($input->keys()->diff($items->modelKeys())->isNotEmpty(), 422, 'Dòng hàng không thuộc phiếu.');
            $location = $resolve ? $transfer->fromLocation : $transfer->toLocation;
            $lines = [];
            $snapshot = [];
            $pending = false;
            $hasReturns = $hasLoss = false;
            foreach ($items as $item) {
                // Quantities have a scale of three in the inventory ledger.
                $sent = (int) round((float) $item->dispatched_qty * 1000);
                $received = (int) round((float) $item->received_qty * 1000);
                $previousReturn = (int) round((float) $item->returned_qty * 1000);
                $previousLoss = (int) round((float) $item->lost_qty * 1000);
                $remaining = $sent - $received - $previousReturn - $previousLoss;
                abort_if($remaining < 0, 409, 'Số liệu điều chuyển không khớp.');
                $line = $input->get($item->id);
                $delta = $returned = $lost = 0;
                if ($resolve) {
                    if ($kind === 'split') {
                        abort_if(($remaining > 0) !== ($line !== null), 422, 'Phải đối chiếu đúng các dòng còn thiếu.');
                        if ($line !== null) {
                            [,$returned,$lost] = $this->splitShortage($item, $line, $remaining);
                        }
                    } else {
                        $returned = $kind === 'return' ? $remaining : 0;
                        $lost = $kind === 'loss' ? $remaining : 0;
                    }
                    if ($returned > 0) {
                        $lines[] = $this->transferLine($item, $location->id, number_format($returned / 1000, 3, '.', ''));
                    }
                    if ($returned || $lost) {
                        $item->update(['returned_qty' => number_format(($previousReturn + $returned) / 1000, 3, '.', ''),
                            'lost_qty' => number_format(($previousLoss + $lost) / 1000, 3, '.', '')]);
                    }
                } else {
                    $delta = $legacy ? $remaining : (int) round((float) ($line['received_qty'] ?? 0) * 1000);
                    abort_if($delta < 0 || $delta > $remaining || (! $item->variant->unit->allows_fraction && $delta % 1000 !== 0), 422, 'Số lượng nhận vượt số còn lại hoặc sai đơn vị.');
                    if ($delta > 0) {
                        $item->update(['received_qty' => number_format(($received + $delta) / 1000, 3, '.', '')]);
                        $lines[] = $this->transferLine($item, $location->id, number_format($delta / 1000, 3, '.', ''));
                    }
                }
                $remaining -= $delta + $returned + $lost;
                $pending = $pending || $remaining > 0;
                $hasReturns = $hasReturns || $previousReturn + $returned > 0;
                $hasLoss = $hasLoss || $previousLoss + $lost > 0;
                $snapshot[] = ['item_id' => $item->id, 'qty' => $delta / 1000, 'remaining' => $remaining / 1000,
                    'returned_qty' => $returned / 1000, 'lost_qty' => $lost / 1000];
            }
            abort_if($kind === 'receive' && ! $lines, 422, 'Nhập số lượng thực nhận.');
            abort_if($kind === 'shortage' && ! $pending, 422, 'Đã nhận đủ, không còn hàng thiếu.');
            $status = match (true) {
                $kind === 'shortage' => 'shortage',
                $pending => 'partial',
                $hasReturns && $hasLoss => 'reconciled',
                $hasReturns => 'returned',
                $hasLoss => 'lost',
                default => 'received',
            };
            $document = $lines ? $this->postTransfer($transfer, $location, $lines, $actor, 'transfer_in') : null;
            $transfer->events()->create(['kind' => $kind, 'actor_id' => $actor, 'details' => $snapshot,
                'note' => $data['note'] ?? null, 'inventory_document_id' => $document?->id]);
            $transfer->update(['status' => $status, 'received_at' => $status === 'received' ? now() : null]);

            return $transfer->load('items', 'events');
        }, 3);
    }

    private function splitShortage(StockTransferItem $item, array $line, int $remaining): array
    {
        $parts = [];
        foreach (['resume_qty', 'returned_qty', 'lost_qty'] as $field) {
            $part = (int) round((float) $line[$field] * 1000);
            abort_if($part < 0 || (! $item->variant->unit->allows_fraction && $part % 1000 !== 0), 422, 'Sai đơn vị phân bổ cho '.$item->variant->sku);
            $parts[] = $part;
        }
        abort_unless(array_sum($parts) === $remaining, 422, 'Tổng phân bổ phải bằng số thiếu của '.$item->variant->sku);

        return $parts;
    }

    private function transferLine(StockTransferItem $item, int $location, string $qty): array
    {
        return ['stock_location_id' => $location, 'variant_id' => $item->variant_id, 'lot_id' => $item->lot_id,
            'quantity' => $qty, 'stock_transfer_item_id' => $item->id];
    }

    private function postTransfer(StockTransfer $transfer, StockLocation $location, array $lines, int $actor, string $type): InventoryDocument
    {
        return $this->createInventoryDocument(['branch_id' => $location->branch_id, 'type' => $type,
            'stock_transfer_id' => $transfer->id, 'status' => 'posted', 'items' => $lines], $actor);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateStockCounts(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->inventory->paginateStockCounts($filters, $perPage);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createStockCount(array $data, int $createdBy): StockCount
    {
        return DB::transaction(function () use ($data, $createdBy): StockCount {
            $location = StockLocation::query()->findOrFail($data['stock_location_id']);

            $count = $this->inventory->createStockCount([
                'stock_location_id' => $location->id,
                'status' => 'counting',
                'started_at' => $data['started_at'] ?? now(),
                'created_by' => $createdBy,
            ]);

            $seen = [];
            foreach ($data['items'] as $index => $item) {
                $sku = $this->catalog->findVariantOrFail($item['variant_id']);
                $lot = (int) ($item['lot_id'] ?? 0);
                $key = $sku->id.':'.$lot;
                if (isset($seen[$key])) {
                    throw ValidationException::withMessages(["items.$index.variant_id" => ['Trùng SKU và lô kiểm kê.']]);
                }
                $seen[$key] = true;
                if (($sku->track_lot || $sku->track_expiry) !== (bool) $lot || ($lot && ! InventoryLot::whereKey($lot)->where('variant_id', $sku->id)->exists())) {
                    throw ValidationException::withMessages(["items.$index.lot_id" => ['Chọn lô phù hợp với SKU kiểm kê.']]);
                }
                if (! $sku->unit->allows_fraction && (float) $item['counted_qty'] !== floor((float) $item['counted_qty'])) {
                    throw ValidationException::withMessages(["items.$index.counted_qty" => ['Đơn vị này chỉ nhận số lượng nguyên.']]);
                }
                $balance = $this->inventory->getOrCreateLockedBalance($location->id, (int) $item['variant_id']);
                $systemQty = $balance->on_hand_qty;

                if (! empty($item['lot_id'])) {
                    $lotBalance = $this->inventory->getOrCreateLockedLotBalance($balance->id, (int) $item['lot_id']);
                    $systemQty = $lotBalance->on_hand_qty;
                }

                StockCountItem::query()->create([
                    'stock_count_id' => $count->id,
                    'variant_id' => (int) $item['variant_id'],
                    'lot_id' => $item['lot_id'] ?? null,
                    'system_qty_snapshot' => $systemQty,
                    'counted_qty' => isset($item['counted_qty']) ? number_format((float) $item['counted_qty'], 3, '.', '') : null,
                    'counted_at' => isset($item['counted_qty']) ? now() : null,
                    'note' => $item['note'] ?? null,
                ]);
            }

            return $count->load(['stockLocation', 'items.variant', 'items.lot']);
        });
    }

    public function approveStockCount(int|string $stockCountId, int $approvedBy): StockCount
    {
        return DB::transaction(function () use ($stockCountId, $approvedBy): StockCount {
            $stockCount = $this->inventory->findStockCountOrFail($stockCountId, true);

            abort_if((int) $stockCount->created_by === $approvedBy, 403, 'Người lập không thể tự duyệt kiểm kê.');
            if ($stockCount->status === 'completed') {
                throw ValidationException::withMessages([
                    'status' => ['Phiếu kiểm kê này đã được chốt hoàn tất.'],
                ]);
            }

            $location = StockLocation::query()->findOrFail($stockCount->stock_location_id);
            $inItems = [];
            $outItems = [];

            foreach ($stockCount->items as $item) {
                if ($item->counted_qty === null) {
                    throw ValidationException::withMessages([
                        'counted_qty' => ["Dòng kiểm kê #{$item->id} chưa nhập số lượng đếm thực tế."],
                    ]);
                }

                $diff = (float) $item->counted_qty - (float) $item->system_qty_snapshot;
                if (abs($diff) >= 0.001) {
                    $payload = [
                        'stock_location_id' => $location->id,
                        'variant_id' => $item->variant_id,
                        'lot_id' => $item->lot_id,
                        'quantity' => abs($diff),
                    ];
                    if ($diff > 0) {
                        $inItems[] = $payload;
                    } else {
                        $outItems[] = $payload;
                    }
                }
            }

            $adjustmentDocId = null;
            if (! empty($inItems)) {
                $doc = $this->createInventoryDocument([
                    'type' => 'adjustment_in',
                    'branch_id' => $location->branch_id,
                    'status' => 'posted',
                    'reason' => "Điều chỉnh tăng từ phiếu kiểm kê #{$stockCount->id}",
                    'items' => $inItems,
                ], $approvedBy);
                $adjustmentDocId = $doc->id;
            }

            if (! empty($outItems)) {
                $doc = $this->createInventoryDocument([
                    'type' => 'adjustment_out',
                    'branch_id' => $location->branch_id,
                    'status' => 'posted',
                    'reason' => "Điều chỉnh giảm từ phiếu kiểm kê #{$stockCount->id}",
                    'items' => $outItems,
                ], $approvedBy);
                $adjustmentDocId ??= $doc->id;
            }

            $stockCount->fill([
                'status' => 'completed',
                'completed_at' => now(),
                'adjustment_document_id' => $adjustmentDocId,
            ])->save();

            return $stockCount->refresh()->load(['stockLocation', 'items.variant', 'items.lot', 'adjustmentDocument']);
        });
    }
}

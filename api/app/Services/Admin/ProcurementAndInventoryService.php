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
                'code' => $data['code'] ?? ('PO-' . strtoupper(Str::random(8))),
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
            $shouldPost = ($data['status'] ?? 'draft') === 'posted';

            $document = $this->inventory->createDocument([
                'code' => $data['code'] ?? ('INV-' . strtoupper(Str::random(8))),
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
                $variant = $this->catalog->findVariantOrFail($item['variant_id']);
                if ($variant->track_lot && empty($item['lot_id'])) {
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

                if ($newOnHand < -0.0001) {
                    throw ValidationException::withMessages([
                        'quantity' => ["Tồn kho tại vị trí #{$balance->stock_location_id} không đủ để xuất."],
                    ]);
                }

                $balance->fill(['on_hand_qty' => number_format($newOnHand, 3, '.', '')])->save();

                if ($docItem->lot_id !== null) {
                    $lotBalance = $this->inventory->getOrCreateLockedLotBalance($balance->id, (int) $docItem->lot_id);
                    $newLotOnHand = (float) $lotBalance->on_hand_qty + $delta;

                    if ($newLotOnHand < -0.0001) {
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
            $transfer = $this->inventory->createTransfer([
                'code' => $data['code'] ?? ('TR-' . strtoupper(Str::random(8))),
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

            foreach ($data['items'] as $item) {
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

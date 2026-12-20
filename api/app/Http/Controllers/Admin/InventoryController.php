<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ApiController;
use App\Http\Requests\Admin\StoreInventoryDocumentRequest;
use App\Http\Requests\Admin\StoreInventoryLotRequest;
use App\Http\Requests\Admin\StorePurchaseOrderRequest;
use App\Http\Requests\Admin\StoreStockCountRequest;
use App\Http\Requests\Admin\StoreStockTransferRequest;
use App\Http\Requests\Admin\StoreSupplierRequest;
use App\Http\Resources\Admin\InventoryBalanceResource;
use App\Http\Resources\Admin\InventoryDocumentResource;
use App\Http\Resources\Admin\PurchaseOrderResource;
use App\Services\Admin\ProcurementAndInventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InventoryController extends ApiController
{
    public function __construct(
        private readonly ProcurementAndInventoryService $inventoryService,
    ) {}

    public function suppliers(Request $request): JsonResponse
    {
        $paginator = $this->inventoryService->paginateSuppliers(
            $request->only(['status', 'q']),
            (int) $request->integer('per_page', 20)
        );

        return $this->paginated($paginator);
    }

    public function storeSupplier(StoreSupplierRequest $request): JsonResponse
    {
        return $this->created($this->inventoryService->createSupplier($request->validated()));
    }

    public function purchaseOrders(Request $request): JsonResponse
    {
        $paginator = $this->inventoryService->paginatePurchaseOrders(
            $request->only(['branch_id', 'supplier_id', 'status']),
            (int) $request->integer('per_page', 20)
        );

        return $this->paginated($paginator, PurchaseOrderResource::class);
    }

    public function storePurchaseOrder(StorePurchaseOrderRequest $request): JsonResponse
    {
        $po = $this->inventoryService->createPurchaseOrder($request->validated(), $this->requireUserId($request));

        return $this->created(new PurchaseOrderResource($po));
    }

    public function balances(Request $request): JsonResponse
    {
        $paginator = $this->inventoryService->paginateBalances(
            $request->only(['branch_id', 'stock_location_id', 'variant_id']),
            (int) $request->integer('per_page', 20)
        );

        return $this->paginated($paginator, InventoryBalanceResource::class);
    }

    public function upsertLot(StoreInventoryLotRequest $request): JsonResponse
    {
        return $this->created($this->inventoryService->upsertLot($request->validated()));
    }

    public function documents(Request $request): JsonResponse
    {
        $paginator = $this->inventoryService->paginateDocuments(
            $request->only(['branch_id', 'type', 'status']),
            (int) $request->integer('per_page', 20)
        );

        return $this->paginated($paginator, InventoryDocumentResource::class);
    }

    public function storeDocument(StoreInventoryDocumentRequest $request): JsonResponse
    {
        $doc = $this->inventoryService->createInventoryDocument($request->validated(), $this->requireUserId($request));

        return $this->created(new InventoryDocumentResource($doc));
    }

    public function postDocument(Request $request, string $id): JsonResponse
    {
        $doc = $this->inventoryService->postInventoryDocument($id, $this->requireUserId($request));

        return $this->ok(new InventoryDocumentResource($doc));
    }

    public function transfers(Request $request): JsonResponse
    {
        $paginator = $this->inventoryService->paginateTransfers(
            $request->only(['status']),
            (int) $request->integer('per_page', 20)
        );

        return $this->paginated($paginator);
    }

    public function storeTransfer(StoreStockTransferRequest $request): JsonResponse
    {
        return $this->created($this->inventoryService->createTransfer($request->validated(), $this->requireUserId($request)));
    }

    public function stockCounts(Request $request): JsonResponse
    {
        $paginator = $this->inventoryService->paginateStockCounts(
            $request->only(['stock_location_id', 'status']),
            (int) $request->integer('per_page', 20)
        );

        return $this->paginated($paginator);
    }

    public function storeStockCount(StoreStockCountRequest $request): JsonResponse
    {
        return $this->created($this->inventoryService->createStockCount($request->validated(), $this->requireUserId($request)));
    }

    public function approveStockCount(Request $request, string $id): JsonResponse
    {
        return $this->ok($this->inventoryService->approveStockCount($id, $this->requireUserId($request)));
    }
}

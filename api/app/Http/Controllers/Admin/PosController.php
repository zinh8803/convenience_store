<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ApiController;
use App\Http\Requests\Admin\CloseCashierShiftRequest;
use App\Http\Requests\Admin\OpenCashierShiftRequest;
use App\Http\Requests\Admin\RecordCashMovementRequest;
use App\Http\Requests\Admin\StorePosTerminalRequest;
use App\Http\Requests\Admin\UpsertSettingRequest;
use App\Http\Resources\Admin\AuditLogResource;
use App\Http\Resources\Admin\CashierShiftResource;
use App\Http\Resources\Admin\PosTerminalResource;
use App\Services\Admin\PosManagementService;
use App\Services\Admin\PromotionAndCrmService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PosController extends ApiController
{
    public function __construct(
        private readonly PosManagementService $posService,
        private readonly PromotionAndCrmService $infraService,
    ) {}

    public function terminals(Request $request): JsonResponse
    {
        $branchId = $request->filled('branch_id') ? (int) $request->input('branch_id') : null;

        return $this->ok(PosTerminalResource::collection($this->posService->listTerminals($branchId)));
    }

    public function storeTerminal(StorePosTerminalRequest $request): JsonResponse
    {
        $terminal = $this->posService->registerTerminal($request->validated());

        return $this->created(new PosTerminalResource($terminal));
    }

    public function shifts(Request $request): JsonResponse
    {
        $paginator = $this->posService->paginateShifts(
            $request->only(['pos_terminal_id', 'status']),
            (int) $request->integer('per_page', 20)
        );

        return $this->paginated($paginator, CashierShiftResource::class);
    }

    public function openShift(OpenCashierShiftRequest $request): JsonResponse
    {
        $shift = $this->posService->openShift($request->validated(), $this->requireUserId($request));

        return $this->created(new CashierShiftResource($shift));
    }

    public function recordCashMovement(RecordCashMovementRequest $request, string $shiftId): JsonResponse
    {
        $movement = $this->posService->recordManualCashMovement(
            $shiftId,
            $request->validated(),
            $this->requireUserId($request)
        );

        return $this->created($movement);
    }

    public function closeShift(CloseCashierShiftRequest $request, string $shiftId): JsonResponse
    {
        $shift = $this->posService->closeShift(
            $shiftId,
            (int) $request->validated('actual_closing_cash'),
            $this->requireUserId($request)
        );

        return $this->ok(new CashierShiftResource($shift));
    }

    public function auditLogs(Request $request): JsonResponse
    {
        $paginator = $this->infraService->paginateAuditLogs(
            $request->only(['branch_id', 'actor_id', 'entity_type', 'action']),
            (int) $request->integer('per_page', 20)
        );

        return $this->paginated($paginator, AuditLogResource::class);
    }

    public function appSettings(): JsonResponse
    {
        return $this->ok($this->infraService->listAppSettings());
    }

    public function upsertAppSetting(UpsertSettingRequest $request): JsonResponse
    {
        $setting = $this->infraService->upsertAppSetting(
            (string) $request->validated('key'),
            $request->validated('value'),
            $this->requireUserId($request)
        );

        return $this->ok($setting);
    }
}

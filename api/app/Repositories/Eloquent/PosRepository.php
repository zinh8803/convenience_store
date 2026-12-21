<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\CashierShift;
use App\Models\CashMovement;
use App\Models\PosTerminal;
use App\Repositories\Contracts\PosRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class PosRepository extends BaseRepository implements PosRepositoryInterface
{
    public function __construct(PosTerminal $model)
    {
        parent::__construct($model);
    }

    public function listTerminals(?int $branchId = null): Collection
    {
        return $this->query()
            ->with('branch')
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->orderBy('code')
            ->get();
    }

    public function findTerminalOrFail(int|string $terminalId, bool $lockForUpdate = false): PosTerminal
    {
        $query = $this->query()->with('branch');
        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->findOrFail($terminalId);
    }

    public function paginateShifts(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return CashierShift::query()
            ->with(['posTerminal.branch', 'cashierBranchUser.user', 'cashMovements'])
            ->when(! empty($filters['pos_terminal_id']), fn ($q) => $q->where('pos_terminal_id', (int) $filters['pos_terminal_id']))
            ->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->latest('opened_at')
            ->paginate($perPage);
    }

    public function findOpenShiftForTerminal(int $terminalId): ?CashierShift
    {
        return CashierShift::query()
            ->where('pos_terminal_id', $terminalId)
            ->whereIn('status', ['open', 'reconciling'])
            ->first();
    }

    public function createShift(array $attributes): CashierShift
    {
        return CashierShift::query()->create($attributes);
    }

    public function findShiftOrFail(int|string $shiftId, bool $lockForUpdate = false): CashierShift
    {
        $query = CashierShift::query()->with(['posTerminal.branch', 'cashierBranchUser.user', 'cashMovements']);
        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->findOrFail($shiftId);
    }

    public function recordCashMovement(array $attributes): CashMovement
    {
        return CashMovement::query()->create($attributes);
    }
}

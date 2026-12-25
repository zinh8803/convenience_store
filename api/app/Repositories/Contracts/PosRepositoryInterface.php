<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\CashierShift;
use App\Models\CashMovement;
use App\Models\PosTerminal;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface PosRepositoryInterface extends BaseRepositoryInterface
{
    public function listTerminals(?int $branchId = null): Collection;

    public function findTerminalOrFail(int|string $terminalId, bool $lockForUpdate = false): PosTerminal;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateShifts(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function findOpenShiftForTerminal(int $terminalId): ?CashierShift;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createShift(array $attributes): CashierShift;

    public function findShiftOrFail(int|string $shiftId, bool $lockForUpdate = false): CashierShift;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function recordCashMovement(array $attributes): CashMovement;
}

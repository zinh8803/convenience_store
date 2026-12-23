<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\BranchUser;
use App\Models\CashierShift;
use App\Models\CashMovement;
use App\Models\PosTerminal;
use App\Repositories\Contracts\InfrastructureRepositoryInterface;
use App\Repositories\Contracts\PosRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PosManagementService
{
    public function __construct(
        private readonly PosRepositoryInterface $pos,
        private readonly InfrastructureRepositoryInterface $infrastructure,
    ) {}

    public function listTerminals(?int $branchId = null): Collection
    {
        return $this->pos->listTerminals($branchId);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function registerTerminal(array $data): PosTerminal
    {
        /** @var PosTerminal $terminal */
        $terminal = $this->pos->create([
            'branch_id' => (int) $data['branch_id'],
            'code' => strtoupper(trim((string) $data['code'])),
            'name' => $data['name'],
            'device_identifier' => $data['device_identifier'] ?? null,
            'status' => $data['status'] ?? 'active',
            'registered_at' => now(),
        ]);

        return $terminal->load('branch');
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateShifts(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->pos->paginateShifts($filters, $perPage);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function openShift(array $data, int $actorId): CashierShift
    {
        return DB::transaction(function () use ($data, $actorId): CashierShift {
            $terminal = $this->pos->findTerminalOrFail($data['pos_terminal_id'], true);

            $cashier = BranchUser::onDuty()->where('branch_id', $terminal->branch_id)
                ->whereHas('user', fn ($q) => $q->where('status', 'active'))
                ->lockForUpdate()->find($data['cashier_branch_user_id']);
            if (! $cashier) {
                throw ValidationException::withMessages([
                    'cashier_branch_user_id' => ['Thu ngân phải đang làm việc tại chi nhánh của máy POS.'],
                ]);
            }

            if ($terminal->status !== 'active') {
                throw ValidationException::withMessages([
                    'pos_terminal_id' => ['Máy POS đang bị vô hiệu hóa, không thể mở ca.'],
                ]);
            }

            if ($this->pos->findOpenShiftForTerminal($terminal->id) !== null) {
                throw ValidationException::withMessages([
                    'pos_terminal_id' => ['Máy POS này đang có ca mở hoặc đang đối soát, không thể mở ca thứ hai.'],
                ]);
            }

            $shift = $this->pos->createShift([
                'pos_terminal_id' => $terminal->id,
                'cashier_branch_user_id' => (int) $data['cashier_branch_user_id'],
                'status' => 'open',
                'opening_cash' => (int) $data['opening_cash'],
                'opened_at' => now(),
            ]);

            $this->infrastructure->recordAudit([
                'actor_id' => $actorId,
                'branch_id' => (int) $terminal->branch_id,
                'action' => 'cashier_shift.opened',
                'entity_type' => 'cashier_shift',
                'entity_id' => (string) $shift->id,
                'before_json' => null,
                'after_json' => ['opening_cash' => $shift->opening_cash],
                'occurred_at' => now(),
            ]);

            return $shift->load(['posTerminal.branch', 'cashierBranchUser.user']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordManualCashMovement(int|string $shiftId, array $data, int $actorId): CashMovement
    {
        return DB::transaction(function () use ($shiftId, $data, $actorId): CashMovement {
            $shift = $this->pos->findShiftOrFail($shiftId, true);

            if ($shift->basket !== null || $shift->status !== 'open') {
                throw ValidationException::withMessages([
                    'status' => ['Chỉ được ghi phiếu thu/chi tiền mặt khi ca đang ở trạng thái open.'],
                ]);
            }

            $type = (string) $data['type'];
            $amount = abs((int) $data['amount']);
            $signed = $type === 'cash_out' ? -$amount : $amount;

            return $this->pos->recordCashMovement([
                'cashier_shift_id' => $shift->id,
                'type' => $type,
                'amount_signed' => $signed,
                'reason' => $data['reason'],
                'created_by' => $actorId,
                'operation_key' => "manual:{$shift->id}:" . Str::uuid()->toString(),
                'occurred_at' => now(),
            ]);
        });
    }

    public function closeShift(int|string $shiftId, int $actualClosingCash, int $closedBy): CashierShift
    {
        return DB::transaction(function () use ($shiftId, $actualClosingCash, $closedBy): CashierShift {
            $shift = $this->pos->findShiftOrFail($shiftId, true);

            if ($shift->basket !== null || $shift->status === 'closed') {
                throw ValidationException::withMessages([
                    'status' => ['Ca thu ngân này đã được đóng trước đó.'],
                ]);
            }

            $movementsSum = (int) $shift->cashMovements()->sum('amount_signed');
            $expected = (int) $shift->opening_cash + $movementsSum;
            $diff = $actualClosingCash - $expected;

            $shift->fill([
                'status' => 'closed',
                'expected_closing_cash' => $expected,
                'actual_closing_cash' => $actualClosingCash,
                'difference_amount' => $diff,
                'closed_at' => now(),
                'closed_by' => $closedBy,
            ])->save();

            return $shift->refresh()->load(['posTerminal.branch', 'cashierBranchUser.user', 'cashMovements']);
        });
    }
}

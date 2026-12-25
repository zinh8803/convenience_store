<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\CashierShift
 */
class CashierShiftResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'pos_terminal_id' => (string) $this->pos_terminal_id,
            'cashier_branch_user_id' => (string) $this->cashier_branch_user_id,
            'status' => $this->status,
            'opening_cash_vnd' => $this->opening_cash,
            'expected_closing_cash_vnd' => $this->expected_closing_cash,
            'actual_closing_cash_vnd' => $this->actual_closing_cash,
            'difference_amount_vnd' => $this->difference_amount,
            'opened_at' => $this->opened_at?->toIso8601String(),
            'closed_at' => $this->closed_at?->toIso8601String(),
            'pos_terminal' => new PosTerminalResource($this->whenLoaded('posTerminal')),
            'cashier' => new BranchUserResource($this->whenLoaded('cashierBranchUser')),
            'cash_movements' => $this->whenLoaded('cashMovements'),
        ];
    }
}

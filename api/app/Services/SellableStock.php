<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\BranchProduct;
use App\Models\InventoryLotBalance;
use App\Models\ProductVariant;

final class SellableStock
{
    public static function pools(iterable $balances, int $branch, int $variant, bool $lock = false): array
    {
        $sku = ProductVariant::findOrFail($variant);
        $listing = BranchProduct::join('branches as b', 'b.id', '=', 'branch_products.branch_id')
            ->where('branch_id', $branch)->where('variant_id', $variant)
            ->first(['safety_stock', 'b.timezone']);
        $safety = (float) $listing?->safety_stock;
        // The expiry date ends at the branch's local midnight.
        $cutoff = now($listing?->timezone ?: 'Asia/Ho_Chi_Minh')->addHour()->toDateString();
        $pools = [];
        foreach ($balances as $balance) {
            $available = max(0, (float) $balance->on_hand_qty - (float) $balance->reserved_qty);
            if (! $sku->track_lot && ! $sku->track_expiry) {
                $pools[] = ['balance' => $balance, 'lot' => null, 'qty' => $available, 'date' => '9999-12-31'];

                continue;
            }
            $lots = InventoryLotBalance::query()->join('inventory_lots as l', 'l.id', '=', 'inventory_lot_balances.lot_id')
                ->where('inventory_balance_id', $balance->id)->where('l.variant_id', $variant)->where('l.status', 'active')
                ->where(fn ($q) => $q->where('l.expires_at', '>=', $cutoff)
                    ->when(! $sku->track_expiry, fn ($q) => $q->orWhereNull('l.expires_at')))
                ->orderByRaw('CASE WHEN l.expires_at IS NULL THEN 1 ELSE 0 END')->orderBy('l.expires_at')->orderBy('l.id')
                ->when($lock, fn ($q) => $q->lockForUpdate())->get(['inventory_lot_balances.*', 'l.expires_at as expiry']);
            foreach ($lots as $lot) {
                $qty = min($available, max(0, (float) $lot->on_hand_qty - (float) $lot->reserved_qty));
                $available -= $qty;
                $pools[] = ['balance' => $balance, 'lot' => $lot, 'qty' => $qty, 'date' => $lot->expiry ?? '9999-12-31'];
            }
        }
        usort($pools, fn ($a, $b) => $a['date'] <=> $b['date']);
        for ($i = count($pools) - 1; $i >= 0 && $safety > 0; $i--) {
            $cut = min($safety, $pools[$i]['qty']);
            $pools[$i]['qty'] -= $cut;
            $safety -= $cut;
        }

        return $pools;
    }
}

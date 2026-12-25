<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\InventoryLot;
use App\Models\ProductVariant;
use App\Models\StockLocation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class StockConversion
{
    private function variant(int $id, int $branch): ProductVariant
    {
        return ProductVariant::where('status', 'active')->whereHas('branchProducts', fn ($q) => $q->where('branch_id', $branch)->where('is_active', true))->findOrFail($id);
    }

    private function line(StockLocation $location, ProductVariant $v, int $milli, ?int $lot): array
    {
        abort_if($milli <= 0 || (! $v->unit->allows_fraction && $milli % 1000), 422, 'Đơn vị không cho phép số lẻ.');
        abort_unless(($v->track_lot || $v->track_expiry) === (bool) $lot, 422, 'Cần chọn lô đúng cấu hình SKU.');
        if ($lot) {
            $batch = InventoryLot::forConversion((int) $location->branch_id)->where('variant_id', $v->id)->lockForUpdate()->findOrFail($lot);
            $today = now($location->branch->timezone ?: 'Asia/Ho_Chi_Minh')->toDateString();
            abort_if(($v->track_expiry && ! $batch->expires_at)
                || ($batch->expires_at && $batch->expires_at->toDateString() <= $today)
                || ($batch->manufactured_at && $batch->manufactured_at->toDateString() > $today),
                422, 'Kiểm tra ngày sản xuất và hạn lô.');
        }

        return ['stock_location_id' => $location->id, 'variant_id' => $v->id, 'lot_id' => $lot, 'quantity' => $milli / 1000];
    }

    public function execute(Request $r, string $action, int $branch, int $ref, int $actor, ProcurementAndInventoryService $inventory): array
    {
        if ($action === 'recipe') {
            $this->variant($ref, $branch);
            $data = $r->validate(['yield' => 'required|integer|min:1|max:10000', 'ingredients' => 'required|array|list|min:1|max:30', 'ingredients.*' => 'array:id,qty,loss', 'ingredients.*.id' => 'required|integer|min:1|distinct', 'ingredients.*.qty' => 'required|numeric|decimal:0,3|min:0.001|max:10000', 'ingredients.*.loss' => 'required|integer|min:0|max:100']);
            foreach ($data['ingredients'] as $row) {
                abort_if($row['id'] == $ref, 422, 'Thành phẩm trùng nguyên liệu.');
                $this->variant((int) $row['id'], $branch);
            }
            $version = DB::table('branch_operations')->where('branch_id', $branch)->where('kind', 'recipe')->where('ref', $ref)->count() + 1;

            return ['version' => $version] + $data;
        }
        $r->validate(['location' => 'required|integer', 'count' => 'required|integer|min:1|max:1000', 'output_lot' => 'nullable|integer|min:1',
            'sources' => 'required|array|list|min:1|max:30', 'sources.*.lot' => 'nullable|integer|min:1', 'sources.*.cost' => 'required|integer|min:0|max:100000000']);
        $location = StockLocation::where('branch_id', $branch)->where('status', 'active')->lockForUpdate()->findOrFail($r->integer('location'));
        $count = $r->integer('count');
        if ($action === 'produce') {
            $recipe = DB::table('branch_operations')->where('branch_id', $branch)->where('kind', 'recipe')->where('id', $ref)->firstOrFail();
            $formula = json_decode($recipe->payload, true);
            $output = (int) $recipe->ref;
            $yield = $formula['yield'] * $count;
            $inputs = $formula['ingredients'];
        } else {
            $r->validate(['output' => 'required|integer|min:1|different:ref', 'ratio' => 'required|integer|min:2|max:1000']);
            $output = $r->integer('output');
            abort_if($output === $ref, 422);
            $yield = $r->integer('ratio') * $count;
            $inputs = [['id' => $ref, 'qty' => 1, 'loss' => 0]];
        }
        abort_unless(count($inputs) === count($r->sources), 422, 'Thiếu lô hoặc giá vốn nguyên liệu.');
        $lines = [];
        $cost = 0;
        foreach ($inputs as $i => $item) {
            $source = $r->sources[$i];
            $milli = (int) round(1000 * $item['qty']) * $count;
            $gross = intdiv($milli * (100 + $item['loss']) + 99, 100);
            $v = $this->variant((int) $item['id'], $branch);
            $lines[] = $this->line($location, $v, $gross, isset($source['lot']) ? (int) $source['lot'] : null) + ['unit_cost' => $source['cost']];
            $cost += $gross * $source['cost'];
        }
        $in = $this->line($location, $this->variant($output, $branch), $yield * 1000, $r->integer('output_lot') ?: null) + ['unit_cost' => round($cost / 1000 / $yield, 6)];
        $post = fn ($type, $items) => $inventory->createInventoryDocument(['branch_id' => $branch, 'status' => 'posted', 'type' => $type, 'reason' => $action.' #'.$ref.' '.$r->key, 'items' => $items], $actor)->id;
        $outDoc = $post('adjustment_out', $lines);
        $inDoc = $post('adjustment_in', [$in]);

        return ['consumed' => $lines, 'received' => $in, 'total_cost' => $cost / 1000, 'out_doc' => $outDoc, 'in_doc' => $inDoc];
    }
}

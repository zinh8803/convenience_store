<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\InventoryLot;
use App\Models\ProductVariant;
use App\Models\StockLocation;
use App\Models\StockTransfer;
use App\Models\User;
use App\Services\Admin\ProcurementAndInventoryService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class TransferSplitSeeder extends Seeder
{
    public function run(ProcurementAndInventoryService $service): void
    {
        if (! app()->environment('testing')) {
            throw new \RuntimeException('Chỉ nạp phiếu phân bổ trong môi trường kiểm thử.');
        }
        DB::transaction(function () use ($service) {
            $sku = ProductVariant::where('sku', 'FM-007')->lockForUpdate()->firstOrFail();
            $milk = ProductVariant::where('sku', 'QA-LOT')->firstOrFail();
            $admin = User::where('email', 'admin@freshmart.test')->firstOrFail();
            foreach (['FM01' => 'FM02', 'FM02' => 'FM03', 'FM03' => 'FM01'] as $from => $to) {
                $code = "QA-$from-SPLIT";
                if (StockTransfer::where('code', $code)->exists()) {
                    continue;
                }
                $source = StockLocation::where('code', $from.'-SALE')->firstOrFail();
                $sender = User::where('email', 'quanly.'.strtolower($from).'@freshmart.test')->firstOrFail();
                $receiver = User::where('email', 'quanly.'.strtolower($to).'@freshmart.test')->firstOrFail();
                $first = InventoryLot::where('lot_code', "QA-$from-MILK")->firstOrFail();
                $second = $service->upsertLot(['variant_id' => $milk->id, 'lot_code' => "QA-$from-SECOND", 'expires_at' => today()->addDays(14)]);
                $service->createInventoryDocument(['branch_id' => $source->branch_id, 'type' => 'receipt', 'status' => 'posted', 'items' => [
                    ['stock_location_id' => $source->id, 'variant_id' => $milk->id, 'lot_id' => $second->id, 'quantity' => 10],
                ]], $admin->id);
                $transfer = $service->createTransfer(['code' => $code, 'from_location_id' => $source->id, 'to_location_id' => StockLocation::where('code', $to.'-SALE')->firstOrFail()->id, 'items' => [
                    ['variant_id' => $sku->id, 'requested_qty' => 8],
                    ['variant_id' => $milk->id, 'lot_id' => $first->id, 'requested_qty' => 6],
                    ['variant_id' => $milk->id, 'lot_id' => $second->id, 'requested_qty' => 5],
                ]], $admin->id);
                $service->transitionTransfer($transfer->id, 'dispatch', $sender->id);
                $service->transitionTransfer($transfer->id, 'receive', $receiver->id, ['version' => 0, 'report_shortage' => true, 'note' => 'Đối chiếu ba dòng thiếu sau đợt nhận đầu.', 'items' => $transfer->items->map(fn ($item) => ['item_id' => $item->id, 'received_qty' => 2])->all()]);
            }
        });
    }
}

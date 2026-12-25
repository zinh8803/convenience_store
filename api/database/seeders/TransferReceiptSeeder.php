<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ProductVariant;
use App\Models\StockLocation;
use App\Models\StockTransfer;
use App\Models\User;
use App\Services\Admin\ProcurementAndInventoryService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class TransferReceiptSeeder extends Seeder
{
    public function run(ProcurementAndInventoryService $service): void
    {
        if (! app()->environment('testing')) {
            throw new \RuntimeException('Chỉ nạp các phiếu này trong database kiểm thử.');
        }
        DB::transaction(function () use ($service) {
            $sku = ProductVariant::where('sku', 'FM-006')->lockForUpdate()->firstOrFail();
            foreach (['FM01' => 'FM02', 'FM02' => 'FM03', 'FM03' => 'FM01'] as $from => $to) {
                $sender = User::where('email', 'quanly.'.strtolower($from).'@freshmart.test')->firstOrFail();
                $receiver = User::where('email', 'quanly.'.strtolower($to).'@freshmart.test')->firstOrFail();
                foreach (['PART', 'SHORT'] as $kind) {
                    $code = "QA-$from-$kind";
                    if (StockTransfer::where('code', $code)->exists()) {
                        continue;
                    }
                    $ticket = $service->createTransfer([
                        'code' => $code,
                        'from_location_id' => StockLocation::where('code', $from.'-SALE')->firstOrFail()->id,
                        'to_location_id' => StockLocation::where('code', $to.'-SALE')->firstOrFail()->id,
                        'items' => [['variant_id' => $sku->id, 'requested_qty' => 5]],
                    ], User::where('email', 'admin@freshmart.test')->firstOrFail()->id);
                    $service->transitionTransfer($ticket->id, 'dispatch', $sender->id);
                    $service->transitionTransfer($ticket->id, 'receive', $receiver->id, [
                        'version' => 0, 'items' => [['item_id' => $ticket->items->first()->id, 'received_qty' => 2]],
                        'report_shortage' => $kind === 'SHORT',
                        'note' => $kind === 'SHORT' ? 'Thiếu 3 sản phẩm khi đối chiếu kiện hàng.' : 'Đợt 1 đã tới kho.',
                    ]);
                }
            }
        });
    }
}

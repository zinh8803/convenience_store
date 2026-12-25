<?php

namespace Database\Seeders;

use App\Models\BranchProduct;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockLocation;
use App\Models\Unit;
use App\Models\User;
use App\Services\Admin\ProcurementAndInventoryService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class PhaseFiveExtensionSeeder extends Seeder
{
    public function run(ProcurementAndInventoryService $inventory): void
    {
        if (! app()->environment('testing') || DB::connection()->getDatabaseName() === 'store_data') {
            throw new \LogicException('Chỉ chạy trên cơ sở dữ liệu thử nghiệm.');
        }
        DB::transaction(function () use ($inventory) {
            $actor = User::where('email', 'admin@freshmart.test')->firstOrFail();
            $kg = Unit::firstOrCreate(['code' => 'KG'], ['name' => 'kg', 'allows_fraction' => true]);
            $bottle = ProductVariant::where('sku', 'FM-005')->firstOrFail()->unit_id;
            foreach ([['QA-KG', 'Gạo thơm', $kg->id, 35000], ['QA-TEA', 'Trà xanh chai lẻ', $bottle, 10000]] as [$sku,$name,$unit,$price]) {
                $p = Product::firstOrCreate(['slug' => strtolower($sku)], ['name' => $name, 'status' => 'active']);
                $v = ProductVariant::firstOrCreate(['sku' => $sku], ['name' => $name, 'product_id' => $p->id, 'unit_id' => $unit, 'default_price' => $price, 'status' => 'active', 'track_lot' => false, 'track_expiry' => false]);
                foreach (StockLocation::whereIn('code', ['FM01-SALE', 'FM02-SALE', 'FM03-SALE'])->get() as $loc) {
                    BranchProduct::firstOrCreate(['branch_id' => $loc->branch_id, 'variant_id' => $v->id], ['is_active' => true]);
                    $code = $sku.'-'.$loc->code;
                    if (! DB::table('inventory_documents')->where('code', $code)->exists()) {
                        $inventory->createInventoryDocument(['type' => 'receipt', 'status' => 'posted', 'code' => $code, 'branch_id' => $loc->branch_id, 'items' => [['variant_id' => $v->id, 'stock_location_id' => $loc->id, 'quantity' => 20, 'unit_cost' => $price * 0.7]]], $actor->id);
                    }
                }
            }
        });
    }
}

<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\BranchUser;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockLocation;
use App\Models\User;
use App\Services\Admin\OrderManagementService;
use App\Services\Admin\ProcurementAndInventoryService;
use App\Services\Customer\CartAndCheckoutService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class BranchOperationsSeeder extends Seeder
{
    public function run(ProcurementAndInventoryService $inventory, CartAndCheckoutService $checkout, OrderManagementService $orders): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \RuntimeException('Chỉ chạy dữ liệu mẫu local.');
        }
        DB::transaction(function () use ($inventory, $checkout, $orders) {
            $admin = User::where('email', 'admin@freshmart.test')->lockForUpdate()->firstOrFail();
            if (DB::table('stock_transfers')->where('code', 'QA-FM01-DRAFT')->exists()) {
                return;
            }
            $buyer = User::create(['name' => 'Khách mẫu vận hành', 'email' => 'qa.operations@freshmart.test', 'password_hash' => Str::random(40), 'status' => 'active']);
            $customer = Customer::create(['user_id' => $buyer->id, 'customer_code' => 'QA-OPS', 'full_name' => $buyer->name, 'phone' => '0900000123', 'email' => $buyer->email, 'status' => 'active']);
            $sku = ProductVariant::where('sku', 'FM-001')->firstOrFail();
            $product = Product::create(['name' => 'Sữa tươi kiểm thử theo lô', 'slug' => 'qa-sua-tuoi-lo', 'status' => 'draft']);
            $milk = ProductVariant::create(['product_id' => $product->id, 'sku' => 'QA-LOT', 'name' => 'Sữa tươi 180 ml · mẫu kho', 'unit_id' => $sku->unit_id, 'default_price' => 9000, 'track_lot' => true, 'track_expiry' => true, 'status' => 'active']);
            $locations = [];
            foreach (['FM01', 'FM02', 'FM03'] as $i => $code) {
                $branch = Branch::where('code', $code)->firstOrFail();
                $loc = StockLocation::where('branch_id', $branch->id)->where('code', $code.'-SALE')->firstOrFail();
                $locations[] = $loc;
                $worker = BranchUser::where('employee_code', "QA-$code-KHO")->onDuty()->firstOrFail();
                $shipper = BranchUser::where('employee_code', "QA-$code-SHIPPER")->onDuty()->firstOrFail();
                $lot = $inventory->upsertLot(['variant_id' => $milk->id, 'lot_code' => "QA-$code-MILK", 'expires_at' => today()->addDays(4 + $i)]);
                $inventory->createInventoryDocument(['branch_id' => $branch->id, 'code' => "QA-$code-IN", 'type' => 'receipt', 'status' => 'posted',
                    'items' => [['stock_location_id' => $loc->id, 'variant_id' => $milk->id, 'lot_id' => $lot->id, 'quantity' => 15 + $i, 'unit_cost' => 6000]]], $worker->user_id);
                $inventory->createStockCount(['stock_location_id' => $loc->id, 'items' => [['variant_id' => $milk->id, 'lot_id' => $lot->id, 'counted_qty' => 15 + $i]]], $worker->user_id);
                $address = CustomerAddress::create(['customer_id' => $customer->id, 'recipient_name' => $buyer->name, 'phone' => $customer->phone, 'address_line' => $branch->address, 'administrative_area' => ['Quận 1', 'Thủ Đức', 'Quận 3'][$i], 'is_default' => $i === 0]);
                foreach (['completed', 'refund', 'counter', 'delivery'] as $kind) {
                    $cart = $checkout->openOrGetCart($customer->id, $branch->id);
                    $checkout->setLineQuantity($customer->id, $cart->id, $sku->id, $i + 1);
                    $order = $checkout->placeOrder($customer->id, $buyer->id, ['cart_id' => $cart->id, 'fulfillment_type' => $kind === 'delivery' ? 'delivery' : 'pickup', 'address_id' => $address->id, 'payment_method' => $kind === 'refund' ? 'bank_transfer' : 'cod']);
                    if ($kind === 'counter') {
                        continue;
                    }
                    if ($kind === 'refund') {
                        $payment = $order->payments()->firstOrFail();
                        $ref = "QA-$code-REFUND";
                        $payment->update(['status' => 'succeeded', 'received_by' => $admin->id, 'paid_at' => now(), 'provider_transaction_id' => $ref]);
                        DB::table('payment_events')->insert(['payment_id' => $payment->id, 'provider' => 'manual', 'merchant_account_ref' => 'web', 'provider_event_id' => $ref, 'event_type' => 'success', 'verification_status' => 'manual', 'processing_status' => 'processed', 'payload_redacted' => json_encode(['amount' => $payment->amount]), 'received_at' => now(), 'processed_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
                        $orders->transitionOrderStatus($order->id, 'cancelled', 'Mẫu chờ hoàn tiền', $admin->id);

                        continue;
                    }
                    $orders->transitionOrderStatus($order->id, 'confirmed', null, $admin->id);
                    if ($kind === 'completed') {
                        $orders->transitionOrderStatus($order->id, 'completed', null, $admin->id);
                    } else {
                        $orders->assignShipper($order->delivery()->firstOrFail()->id, $shipper->id, $admin->id);
                    }
                }
            }
            $unit = ProductVariant::where('sku', 'FM-004')->firstOrFail();
            foreach ($locations as $i => $from) {
                foreach (['DRAFT', 'SENT', 'DONE'] as $index => $stage) {
                    $transfer = $inventory->createTransfer(['from_location_id' => $from->id, 'to_location_id' => $locations[($i + 1) % 3]->id,
                        'code' => 'QA-'.$from->branch->code.'-'.$stage, 'items' => [['variant_id' => $unit->id, 'requested_qty' => 1 + $index]]], $admin->id);
                    if ($index > 0) {
                        $inventory->transitionTransfer($transfer->id, 'dispatch', $admin->id);
                    }
                    if ($index === 2) {
                        $inventory->transitionTransfer($transfer->id, 'receive', $admin->id);
                    }
                }
            }
        });
    }
}

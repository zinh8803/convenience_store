<?php

declare(strict_types=1);

namespace Tests\Feature;

use Database\Seeders\BranchOperationsSeeder;
use Database\Seeders\BranchStaffSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\StoreSampleTestCase;

final class BranchOperationsTest extends StoreSampleTestCase
{
    private const ROOT = '/api/v1/admin/inventory/transfers';

    public function test_all_branch_profiles_and_sample_data(): void
    {
        $this->seed(BranchStaffSeeder::class);
        $this->seed(BranchOperationsSeeder::class);
        $this->seed(BranchOperationsSeeder::class);
        $this->assertDatabaseCount('stock_transfers', 9);
        foreach ([1, 2, 3] as $branch) {
            $code = "fm0$branch";
            foreach (['quanly' => 'sales-report', 'xem' => 'inventory/transfers', 'don' => 'orders', 'kho' => 'inventory/balances', 'duyet' => 'inventory/stock-counts', 'thungan' => 'payments', 'hoan' => 'payments', 'doisoat' => 'payment-events', 'baocao' => 'sales-report', 'shipper' => 'deliveries'] as $role => $page) {
                $this->login("$role.$code");
                $rows = $this->getJson('/api/v1/admin/'.$page)->assertOk()->json('data');
                $this->assertNotEmpty($rows, "$role.$code");
                $this->getJson('/api/v1/admin/roles')->assertForbidden();
                if ($role === 'shipper') {
                    $this->assertCount(1, $rows);
                } else {
                    $this->getJson('/api/v1/admin/'.$page.'?branch_id='.($branch % 3 + 1))->assertForbidden();
                }
                if ($role === 'xem') {
                    $this->assertCount(6, $rows);
                }
            }
        }
    }

    public function test_transfer_state_scope_lots_and_stock(): void
    {
        $this->seed(BranchStaffSeeder::class);
        $this->seed(BranchOperationsSeeder::class);
        $base = self::ROOT;
        $this->login('chuyenkho');
        $this->getJson("$base/locations")->assertJsonCount(2, 'data');
        $variant = DB::table('product_variants')->where('sku', 'QA-LOT')->value('id');
        $balance = fn ($location, $sku) => DB::table('inventory_balances')->where('stock_location_id', $location)->where('variant_id', $sku)->value('on_hand_qty');
        $payload = ['from_location_id' => 1, 'to_location_id' => 2, 'items' => [['variant_id' => $variant, 'lot_id' => 1, 'requested_qty' => 2], ['variant_id' => 1, 'requested_qty' => 1]]];
        foreach ([['lot_id' => 2], ['requested_qty' => 20], ['requested_qty' => 0.5], ['lot_id' => null]] as $change) {
            $this->postJson($base, array_replace_recursive($payload, ['items' => [$change]]))->assertUnprocessable();
        }
        $this->postJson($base, array_replace_recursive($payload, ['items' => [1 => $payload['items'][0]]]))->assertUnprocessable();
        $this->postJson($base, array_replace($payload, ['to_location_id' => 3]))->assertForbidden();
        $start = $balance(1, 1);
        $id = $this->postJson($base, $payload)->assertCreated()->json('data.id');
        $this->assertEquals($start, $balance(1, 1));
        $this->postJson("$base/$id/receive")->assertConflict();
        $this->login('quanly.fm03');
        $this->getJson($base)->assertJsonMissing(['code' => DB::table('stock_transfers')->where('id', $id)->value('code')]);
        $this->postJson("$base/$id/receive")->assertForbidden();
        $this->login('xem.fm01');
        foreach (['dispatch', 'cancel', 'receive'] as $action) {
            $this->postJson("$base/$id/$action")->assertForbidden();
        }
        $this->login('quanly.fm02');
        $this->postJson("$base/$id/dispatch")->assertForbidden();
        $this->login('quanly.fm01');
        $this->postJson("$base/$id/dispatch")->assertOk();
        $this->postJson("$base/$id/dispatch")->assertConflict();
        $this->postJson("$base/$id/cancel")->assertConflict();
        $this->postJson("$base/$id/receive")->assertForbidden();
        $this->assertEquals($start - 1, $balance(1, 1));
        $this->assertEquals(13, $balance(1, $variant));
        $this->assertEquals(16, $balance(2, $variant));
        $this->login('quanly.fm02');
        $this->postJson("$base/$id/receive")->assertOk();
        $this->postJson("$base/$id/receive")->assertConflict();
        $this->assertEquals(18, $balance(2, $variant));
        $this->assertEquals(2, DB::table('inventory_documents')->where('stock_transfer_id', $id)->count());
        $this->assertDatabaseHas('inventory_lot_balances', ['inventory_balance_id' => DB::table('inventory_balances')->where('stock_location_id', 2)->where('variant_id', $variant)->value('id'), 'lot_id' => 1, 'on_hand_qty' => 2]);
        $this->login('chuyenkho');
        $id = $this->postJson($base, $payload)->assertCreated()->json('data.id');
        $this->postJson("$base/$id/cancel")->assertOk();
        $this->postJson("$base/$id/dispatch")->assertConflict();
        $this->assertDatabaseMissing('inventory_documents', ['stock_transfer_id' => $id]);
        $id = $this->postJson($base, $payload)->assertCreated()->json('data.id');
        DB::table('inventory_balances')->where(['stock_location_id' => 1, 'variant_id' => 1])->update(['reserved_qty' => $start - 1]);
        $this->postJson("$base/$id/dispatch")->assertUnprocessable();
        $this->assertDatabaseMissing('inventory_documents', ['stock_transfer_id' => $id]);
        $this->assertDatabaseHas('stock_transfers', ['id' => $id, 'status' => 'draft']);
    }

    public function test_staff_from_stock_count_to_order_payment_refund_and_delivery(): void
    {
        Storage::fake('local');
        $this->seed(BranchStaffSeeder::class);
        $this->seed(BranchOperationsSeeder::class);
        $root = '/api/v1/admin';
        foreach ([1, 2, 3] as $n) {
            $code = 'fm0'.$n;
            $this->login("kho.$code");
            $this->getJson("$root/lot-alerts")->assertJsonCount(1, 'data');
            $this->postJson("$root/inventory/documents", ['type' => 'receipt', 'branch_id' => $n, 'status' => 'posted', 'items' => [['stock_location_id' => $n, 'variant_id' => 2, 'quantity' => 1]]])->assertCreated();
            $count = $this->postJson("$root/inventory/stock-counts", ['stock_location_id' => $n, 'items' => [['variant_id' => 2, 'counted_qty' => 24]]])->assertCreated()->json('data.id');
            $this->postJson("$root/inventory/stock-counts/$count/approve")->assertForbidden();
            $this->login("duyet.$code");
            $this->postJson("$root/inventory/stock-counts/$count/approve")->assertOk();
            $payment = DB::table('payments as p')->join('orders as o', 'o.id', '=', 'p.order_id')->where(['o.branch_id' => $n, 'o.status' => 'pending', 'o.fulfillment_type' => 'pickup'])->latest('p.id')->first(['p.id', 'p.amount', 'p.order_id']);
            $this->login("thungan.$code");
            $this->postJson("$root/payments/$payment->id/record", ['reference' => 'COUNTER-'.$n, 'amount' => $payment->amount, 'result' => 'success'])->assertOk()->assertJsonPath('data.result', 'processed');
            $this->login("don.$code");
            foreach (['confirmed', 'completed'] as $status) {
                $this->postJson("$root/orders/$payment->order_id/status", compact('status'))->assertOk();
            }
            $this->login("doisoat.$code");
            $this->getJson("$root/payment-events")->assertJsonFragment(['name' => 'COUNTER-'.$n]);
            $this->postJson("$root/payments/$payment->id/record")->assertForbidden();
            $this->login("hoan.$code");
            $paid = DB::table('payments')->where('provider_transaction_id', 'QA-'.strtoupper($code).'-REFUND')->first();
            $this->postJson("$root/refunds", ['payment_id' => $paid->id, 'amount' => $paid->amount, 'reason' => 'QA'])->assertSuccessful();
            $this->login("shipper.$code");
            $delivery = DB::table('deliveries as d')->join('orders as o', 'd.order_id', '=', 'o.id')->where(['o.branch_id' => $n, 'd.status' => 'assigned'])->first(['d.id', 'd.cod_expected_amount']);
            $url = "/api/v1/me/deliveries/$delivery->id/event";
            $this->postJson($url, ['event' => 'picked_up'])->assertOk();
            $file = UploadedFile::fake()->createWithContent('proof.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aLKoAAAAASUVORK5CYII='));
            $this->postJson($url, ['event' => 'delivered', 'amount' => $delivery->cod_expected_amount, 'proof' => $file])->assertOk();
            $this->login("baocao.$code");
            $this->getJson("$root/sales-report")->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $n)->assertJsonPath('data.0.outstanding', $delivery->cod_expected_amount);
            $collection = DB::table('cod_collections')->where('delivery_id', $delivery->id)->first();
            $settlement = [
                'branch_id' => $n,
                'shipper_branch_user_id' => $collection->collector_branch_user_id,
                'cod_collection_ids' => [$collection->id],
                'received_amount' => $collection->amount,
            ];
            $this->postJson("$root/cod-settlements", $settlement)->assertForbidden();
            $this->login($n === 1 ? 'quanly.fm02' : 'quanly.fm01');
            $this->postJson("$root/cod-settlements", $settlement)->assertForbidden();
            $this->login("quanly.$code");
            $this->postJson("$root/cod-settlements", $settlement)->assertCreated();
            $this->postJson("$root/cod-settlements", $settlement)->assertUnprocessable();
            $this->getJson("$root/sales-report")->assertJsonPath('data.0.outstanding', 0);
        }
    }
}

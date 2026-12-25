<?php

namespace Tests\Feature;

use App\Http\Controllers\ShipperDeliveryController;
use App\Models\Delivery;
use App\Models\InventoryLot;
use App\Models\ProductVariant;
use App\Models\Unit;
use App\Services\Admin\ProcurementAndInventoryService;
use Database\Seeders\BranchStaffSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\StoreSampleTestCase;

class ExtensionsTest extends StoreSampleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(BranchStaffSeeder::class);
    }

    private function op($name, $ref, $data = [], $status = 200, $branch = 1)
    {
        $res = $this->postJson('/api/v1/extensions/'.$name, $data + ['ref' => $ref, 'branch_id' => $branch, 'key' => (string) Str::uuid()]);
        $this->assertSame($status, $res->status(), substr($res->getContent(), 0, 500));

        return $res->json('data');
    }

    public function test_conversion_rights_cost_atomicity_and_replay(): void
    {
        foreach ([1, 2, 3] as $i) {
            $this->login("kho.fm0$i");
            $this->getJson('/api/v1/extensions?branch_id='.$i)->assertOk();
            $this->getJson('/api/v1/extensions?branch_id='.($i % 3 + 1))->assertForbidden();
            $rec = $this->op('recipe', 1, ['yield' => 2, 'ingredients' => [['id' => 2, 'qty' => 1, 'loss' => 0], ['id' => 3, 'qty' => 2, 'loss' => 0]]], 200, $i);
            $batch = ['location' => $i, 'count' => 1, 'sources' => [['cost' => 3000], ['cost' => 1000]], 'key' => (string) Str::uuid()];
            $result = $this->op('produce', $rec['id'], $batch, 200, $i);
            $this->assertEquals(2500, $result['payload']['received']['unit_cost']);
            $this->assertTrue($this->op('produce', $rec['id'], $batch, 200, $i)['replayed']);
            $this->op('produce', $rec['id'], ['count' => 2] + $batch, 409, $i);
            $split = ['output' => 2, 'ratio' => 6, 'location' => $i, 'count' => 1, 'sources' => [['cost' => 6000]]];
            $this->op('split', 3, $split, 200, $i);
            $before = DB::table('inventory_documents')->count();
            $this->op('split', 3, ['count' => 999] + $split, 422, $i);
            $this->assertDatabaseCount('inventory_documents', $before);
            $this->login("xem.fm0$i");
            $this->op('split', 3, $split, 403, $i);
        }
    }

    public function test_transfer_route_requires_all_stops(): void
    {
        $this->login('quanly.fm01');
        $svc = app(ProcurementAndInventoryService::class);
        $id = $svc->createTransfer(['from_location_id' => 1, 'to_location_id' => 2, 'items' => [['variant_id' => 1, 'requested_qty' => 1]]], 1)->id;
        $this->op('route', $id, ['stops' => ['Hub']]);
        $svc->transitionTransfer($id, 'dispatch', 1);
        try {
            $svc->transitionTransfer($id, 'receive', 1);
            $this->fail('Early receipt');
        } catch (HttpException $e) {
            $this->assertSame(409, $e->getStatusCode());
        }
        $leg = ['cost' => 2000, 'note' => 'OK'];
        $this->op('leg', $id, ['step' => 2] + $leg, 409);
        $this->op('leg', $id, ['step' => 1] + $leg);
        $this->assertSame(4000, $this->op('leg', $id, ['step' => 2] + $leg)['payload']['cost_total']);
        $this->assertSame('received', $svc->transitionTransfer($id, 'receive', 1)->status);
    }

    public function test_partner_delivery_and_invoice(): void
    {
        $this->login('khach');
        $cart = $this->postJson('/api/v1/carts', ['branch_id' => 1])->json('data.id');
        $this->putJson("/api/v1/carts/$cart/items/1", ['quantity' => 1])->assertOk();
        $o = $this->postJson('/api/v1/orders', ['cart_id' => $cart, 'fulfillment_type' => 'delivery', 'address_id' => 1, 'payment_method' => 'cod'])->assertCreated()->json('data');
        $id = $o['id'];
        $this->login('quanly.fm01');
        foreach (['confirmed', 'preparing'] as $state) {
            $this->postJson("/api/v1/admin/orders/$id/status", ['status' => $state])->assertOk();
        }
        $this->postJson("/api/v1/admin/orders/$id/pack")->assertOk();
        $this->op('handover', $id, ['carrier' => 'QA', 'tracking' => 'QA-01', 'cost' => 500]);
        $this->login('khach');
        $pin = $this->getJson("/api/v1/orders/$id")->assertOk()->json('data.delivery.delivery_otp');
        $this->assertNotNull($pin);
        $this->login('quanly.fm01');
        $wrong = $pin === '000000' ? '000001' : '000000';
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->op('deliver', $id, ['amount' => $o['total_vnd'], 'otp' => $wrong], 422);
        }
        $this->op('deliver', $id, ['amount' => $o['total_vnd'], 'otp' => $pin], 429);
        $this->travel(11)->minutes();
        $pin = ShipperDeliveryController::code(Delivery::where('order_id', $id)->firstOrFail());
        $this->op('deliver', $id, ['amount' => 0, 'otp' => $pin], 422);
        $this->op('deliver', $id, ['amount' => $o['total_vnd'], 'otp' => $pin]);
        $this->op('invoice', $id);
        $this->op('invoice', $id, [], 409);
        $this->op('adjust', $id, ['note' => 'QA'], 409);
        $this->login('doisoat.fm01');
        $this->op('dispute', $id, ['amount' => 1, 'note' => 'Short']);
        $this->login('quanly.fm01');
        $this->op('resolve', $id, ['amount' => $o['total_vnd'], 'note' => 'Done']);
        $item = DB::table('order_items')->where('order_id', $id)->first();
        $this->login('khach');
        $ret = $this->postJson('/api/v1/returns', ['order_id' => $id, 'reason' => 'QA return', 'items' => [['order_item_id' => $item->id, 'quantity' => 1]]])->assertCreated()->json('data.id');
        $this->login('admin');
        $this->postJson("/api/v1/admin/returns/$ret/approve")->assertOk();
        $payment = DB::table('payments')->where('order_id', $id)->value('id');
        $this->login('hoan.fm01');
        $this->postJson('/api/v1/admin/refunds', ['payment_id' => $payment, 'return_id' => $ret, 'amount' => $item->line_total, 'reason' => 'QA refund'])->assertCreated();
        $adjust = $this->op('adjust', $id, ['note' => 'QA refund']);
        $this->assertSame(-$item->line_total, $adjust['payload']['difference']);
        $this->op('adjust', $id, ['note' => 'QA retry'], 409);
    }

    public function test_recipe_consumption_and_expiry_are_lot_scoped(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-25 18:00:00', 'UTC'));
        $this->login('kho.fm01');
        $v = ProductVariant::findOrFail(7);
        $v->update(['track_lot' => true, 'track_expiry' => true]);
        $lot = InventoryLot::create(['variant_id' => 7, 'lot_code' => 'TRACE', 'status' => 'active', 'expires_at' => today()->addDays(2)]);
        app(ProcurementAndInventoryService::class)->createInventoryDocument(['branch_id' => 1, 'status' => 'posted', 'type' => 'receipt', 'items' => [['variant_id' => 7, 'lot_id' => $lot->id, 'stock_location_id' => 1, 'quantity' => 5]]], 1);
        $recipe = $this->op('recipe', 1, ['yield' => 1, 'ingredients' => [['id' => 7, 'qty' => 2, 'loss' => 0]]]);
        $data = ['location' => 1, 'count' => 1, 'sources' => [['lot' => $lot->id, 'cost' => 2000]]];
        $this->op('produce', $recipe['id'], $data);
        $this->assertDatabaseHas('inventory_lot_balances', ['lot_id' => $lot->id, 'on_hand_qty' => 3]);
        $lot->update(['expires_at' => '2026-12-26']);
        // Already the 26th in FM01. Conversion excludes lots expiring today.
        $this->op('produce', $recipe['id'], $data, 422);
        $lot->update(['expires_at' => '2026-12-28', 'manufactured_at' => '2026-12-27']);
        $this->op('produce', $recipe['id'], $data, 422);
        $this->assertDatabaseHas('inventory_lot_balances', ['lot_id' => $lot->id, 'on_hand_qty' => 3]);
    }

    public function test_scale_and_offline(): void
    {
        $this->login('quanly.fm01');
        $terminal = $this->postJson('/api/v1/counter/register', ['branch_id' => 1, 'code' => 'OFF1', 'name' => 'Test'])->assertOk()->json('data.id');
        $this->login('thungan.fm01');
        $ctx = ['terminal_id' => $terminal, 'branch_id' => 1];
        $call = function ($act, $data, $status = 200) use (&$ctx) {
            $res = $this->postJson('/api/v1/counter/'.$act, $data + $ctx + ['key' => (string) Str::uuid()]);
            $this->assertSame($status, $res->status(), substr($res->getContent(), 0, 420));
            if ($s = $res->json('data.shift')) {
                $ctx['shift_id'] = $s['id'];
                $ctx['version'] = $s['version'];
            }

            return $res->json('data');
        };
        $call('open', ['amount' => 0]);
        $this->getJson('/api/v1/counter/catalog?branch_id=1')->assertOk();
        Unit::firstOrCreate(['code' => 'KG'], ['name' => 'kg', 'allows_fraction' => true]);
        ProductVariant::find(1)->update(['unit_id' => DB::table('units')->where('code', 'KG')->value('id')]);
        $call('scan', ['barcode' => 'FM-001', 'weight' => '0.1234'], 422);
        $call('scan', ['barcode' => 'FM-002', 'weight' => '0.125'], 422);
        $s = $call('scan', ['barcode' => 'FM-001', 'weight' => '0.125'])['shift'];
        $this->assertSame(4375, $s['basket']['total']);
        $call('pay', ['method' => 'cash', 'amount' => 5000]);
        $price = ProductVariant::find(2)->default_price;
        $data = ['method' => 'cash', 'amount' => $price, 'expected_total' => $price, 'sold_at' => now()->toIso8601String(), 'lines' => [['id' => 2, 'qty' => 1, 'price' => $price]], 'key' => (string) Str::uuid()] + $ctx;
        $call('offline', ['lines' => [['id' => 2, 'qty' => 1, 'price' => 1]]] + $data, 409);
        $call('offline', ['method' => 'qr'] + $data, 422);
        $call('offline', ['amount' => 500001, 'expected_total' => 500001] + $data, 422);
        $balance = DB::table('inventory_balances')->where('stock_location_id', 1)->where('variant_id', 2);
        $available = $balance->value('on_hand_qty');
        $balance->update(['on_hand_qty' => 0]);
        $call('offline', $data, 409);
        $this->assertDatabaseCount('pos_receipts', 1);
        $balance->update(['on_hand_qty' => $available]);
        $first = $call('offline', $data);
        $call('offline-void', ['reason' => 'QA'] + $data, 409);
        $call('offline-void', ['key' => (string) Str::uuid(), 'reason' => 'Đã trả khách', 'amount' => 12000]);
        $this->assertSame($first['receipt']['number'],$call('offline',$data)['receipt']['number']);
        $this->assertDatabaseCount('pos_receipts',2);
    }
}
